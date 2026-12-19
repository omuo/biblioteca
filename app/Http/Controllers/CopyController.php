<?php

namespace App\Http\Controllers;

use App\Models\Copy;
use App\Models\Edition;
use App\Models\Library;
use App\Support\Audit;
use App\Support\Signature;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CopyController extends CatalogController
{
    public const MAX_FILE_KB = 51200;

    public const FILE_TYPES = 'pdf,epub,mobi,azw3,djvu,cbz,cbr,txt,rtf,doc,docx,odt,dwg,dxf,svg,jpg,jpeg,png,tif,tiff,webp,zip';

    public static function copyRules(Library $library): array
    {
        return [
            'medium' => ['nullable', Rule::in(Copy::MEDIA)],
            'digital_source' => ['nullable', 'required_if:medium,digital', Rule::in(Copy::SOURCES)],
            'digital_location' => ['nullable', 'string', 'max:1000'],
            'file_format' => ['nullable', 'string', 'max:20'],
            'file' => ['nullable', 'file', 'max:'.self::MAX_FILE_KB, 'mimes:'.self::FILE_TYPES],
            'remove_file' => ['nullable', 'boolean'],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('library_id', $library->id)],
            'condition' => ['required', Rule::in(Copy::CONDITIONS)],
            'acquired_on' => ['nullable', 'date'],
            'acquired_from' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['nullable', 'string', 'size:3', 'alpha'],
            'acquisition_method' => ['nullable', Rule::in(Copy::METHODS)],
            'current_value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'signature' => ['nullable', 'string', 'max:60'],
            'inventory_number' => ['nullable', 'string', 'max:40'],
            'barcode' => ['nullable', 'string', 'max:40'],
            'inscription' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** Acepta «19,95» además de «19.95». */
    public static function commaPrice(Request $request): void
    {
        foreach (['price', 'current_value'] as $k) {
            if (is_string($request->input($k))) {
                $request->merge([$k => str_replace(',', '.', trim($request->input($k)))]);
            }
        }
    }

    /** Cadenas vacías a null y moneda en mayúsculas (si hay precio y no moneda, euros). */
    public static function clean(array $v): array
    {
        $v = array_map(fn ($x) => $x === '' ? null : $x, $v);
        if (array_key_exists('medium', $v)) {
            $v['medium'] ??= 'physical';
        }
        if (isset($v['currency'])) {
            $v['currency'] = strtoupper($v['currency']);
        } elseif (isset($v['price']) || isset($v['current_value'])) {
            $v['currency'] = 'EUR';
        }

        return $v;
    }

    public function store(Request $request, Library $library, Edition $edition)
    {
        $this->canEdit($library);
        self::commaPrice($request);
        $data = $request->validate(self::copyRules($library));
        $this->checkDigital($request, $data, null);
        $copy = new Copy(self::clean(Arr::except($data, ['file', 'remove_file'])));
        $copy->library_id = $library->id;
        $copy->edition_id = $edition->id;
        $copy->signature ??= Signature::forWork($edition->work) ?: null;
        $copy->save();
        $this->storeFile($request, $library, $copy);
        Audit::log('copy.created', $copy, ['edition' => $edition->id], $library->id);

        return redirect()->route('works.show', [$library, $edition->work_id])->with('status', __('app.saved'));
    }

    public function update(Request $request, Library $library, Copy $copy)
    {
        $this->canEdit($library);
        self::commaPrice($request);
        $data = $request->validate(self::copyRules($library));
        $this->checkDigital($request, $data, $copy);
        $copy->fill(self::clean(Arr::except($data, ['file', 'remove_file'])));
        if (! $copy->isDigital()) {
            $copy->fill(['digital_source' => null, 'digital_location' => null, 'file_format' => null]);
            $this->dropFile($copy);
        }
        $copy->signature ??= Signature::forWork($copy->edition->work) ?: null;
        $copy->save();
        $this->storeFile($request, $library, $copy);
        Audit::log('copy.updated', $copy, [], $library->id);

        return redirect()->route('works.show', [$library, $copy->edition->work_id])->with('status', __('app.saved'));
    }

    public function destroy(Library $library, Copy $copy)
    {
        $this->canEdit($library);
        if ($copy->loans()->open()->exists()) {
            return back()->with('warning', __('loans.cannot_delete'));
        }
        $copy->delete();
        Audit::log('copy.deleted', $copy, [], $library->id);

        return redirect()->route('works.show', [$library, $copy->edition->work_id])->with('status', __('catalog.trashed_copy'));
    }

    /** Valida la ubicación según el tipo: enlace http(s), id numérico de Paperless, archivo subido o ruta libre. */
    private function checkDigital(Request $request, array $data, ?Copy $copy): void
    {
        if (($data['medium'] ?? 'physical') !== 'digital') {
            return;
        }
        $loc = trim((string) ($data['digital_location'] ?? ''));
        $err = match ($data['digital_source']) {
            'url' => preg_match('#^https?://\S+$#i', $loc) ? null : __('catalog.digital.err_url'),
            'paperless' => ctype_digit($loc) ? null : __('catalog.digital.err_paperless'),
            'path' => $loc !== '' ? null : __('catalog.digital.err_path'),
            'upload' => ($request->hasFile('file') || ($copy?->file_path && ! $request->boolean('remove_file'))) ? null : __('catalog.digital.err_upload'),
        };
        if ($err) {
            throw \Illuminate\Validation\ValidationException::withMessages([$data['digital_source'] === 'upload' ? 'file' : 'digital_location' => $err]);
        }
    }

    private function storeFile(Request $request, Library $library, Copy $copy): void
    {
        if ($copy->medium !== 'digital' || $copy->digital_source !== 'upload') {
            $this->dropFile($copy);

            return;
        }
        $file = $request->file('file');
        if (! $file) {
            return;
        }
        $this->dropFile($copy);
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $path = $file->storeAs('documents/'.$library->id, Str::random(40).'.'.$ext, 'local');
        $copy->forceFill([
            'file_path' => $path,
            'file_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'file_size' => $file->getSize(),
            'file_sha256' => hash_file('sha256', Storage::disk('local')->path($path)),
            'file_format' => $copy->file_format ?: $ext,
        ])->save();
    }

    private function dropFile(Copy $copy): void
    {
        if ($copy->file_path) {
            Storage::disk('local')->delete($copy->file_path);
            $copy->forceFill(['file_path' => null, 'file_name' => null, 'file_size' => null, 'file_sha256' => null])->save();
        }
    }

    /** Descarga del archivo subido: privado, solo para miembros de la biblioteca. */
    public function file(Library $library, Copy $copy)
    {
        $this->canView($library);
        abort_unless($copy->file_path && Storage::disk('local')->exists($copy->file_path), 404);
        Audit::log('copy.downloaded', $copy, [], $library->id);

        return Storage::disk('local')->download($copy->file_path, $copy->file_name ?: basename($copy->file_path), ['X-Content-Type-Options' => 'nosniff']);
    }
}
