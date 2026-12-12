# Clave gratuita de Google Books (búsqueda por ISBN)

Sin clave, Google Books comparte una cuota diaria con todo el mundo y casi siempre responde «límite agotado». Con una clave propia (gratuita) funciona de forma fiable.

1. Entra en <https://console.cloud.google.com/> con tu cuenta de Google y acepta las condiciones.
2. Arriba, pulsa el selector de proyectos → **Proyecto nuevo** → nombre «Biblioteca» → **Crear**.
3. Menú ☰ → **APIs y servicios** → **Biblioteca** → busca **Books API** → **Habilitar**.
4. **APIs y servicios** → **Credenciales** → **Crear credenciales** → **Clave de API**. Copia la clave.
5. (Recomendado) Pulsa **Restringir clave** → en «Restricciones de API» elige **Books API** → Guardar.
6. En la aplicación: **Ajustes** → «Clave de la API de Google Books» → pega la clave → **Guardar**.
7. Pulsa **Probar la búsqueda por ISBN** para comprobarlo: debe decir «Funciona».
