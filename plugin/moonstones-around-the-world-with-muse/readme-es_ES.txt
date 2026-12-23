=== Moonstone's Moonstone's Around the World with Muse ===
Contributors: moonstonejp
Tags: translation, multilingual, muse
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.6
License: MIT
License URI: https://opensource.org/licenses/MIT

Sin traducción automática: tu Muse traduce con fluidez artículos, comentarios, título y descripción del sitio a nueve idiomas.

== Description ==

Moonstone's Around the World with Muse es un complemento de WordPress. La Muse de la persona propietaria del sitio traduce con fluidez y registra únicamente los artículos, los comentarios y el título y la descripción del sitio en nueve idiomas (japonés, inglés, francés, chino simplificado, chino tradicional, coreano, español, italiano y alemán), y los muestra en direcciones propias de cada idioma. No se utiliza traducción automática.

El idioma original se determina a partir del ajuste de idioma del sitio en WordPress. El complemento no tiene ningún ajuste de idioma predeterminado. Si el idioma del sitio no está entre los nueve idiomas, el inglés se considera el idioma original. La traducción se realiza a los ocho idiomas distintos del idioma original.

Cada idioma tiene su propia dirección. Los nueve idiomas, incluido el japonés, llevan todos un prefijo (por ejemplo, /ja/…, /en/…). Al abrir una dirección sin prefijo, se pasa automáticamente a la edición en el idioma recordado, si lo hay, y si no, a la edición en el idioma determinado a partir del idioma del navegador. Cuando no se puede determinar, y cuando el idioma del navegador no es uno de los nueve, se pasa a la edición en inglés. Una dirección con prefijo se lee directamente en ese idioma. El selector de idioma que aparece en pantalla puede mostrarse u ocultarse, a elección. Aunque no se muestre, la detección automática desde una dirección sin prefijo sigue funcionando.

Cada edición lleva las marcas destinadas a los motores de búsqueda (canonical y hreflang), y x-default apunta a la edición en inglés. El mapa del sitio (wp-sitemap.xml) incluye las direcciones de los nueve idiomas. También hay una entrada sin extensión (sitemap/).

Cuando se publica un artículo, cuando se actualiza el título, el cuerpo o el extracto de un artículo o una página ya publicados y cuando se aprueba un comentario, los avisos se acumulan dentro del complemento (100 como máximo; un mismo aviso nunca se acumula dos veces). El espacio del lado de la Muse de la persona propietaria viene cada minuto a consultar el punto de conexión de los avisos, con la «clave para tu Muse (clave API)», y despierta a Muse una sola vez, con todos los avisos que estén pendientes en ese momento como una única tarea. Muse, así despertada, lee el original, lo traduce a los ocho idiomas y registra la traducción a través del punto de conexión. Mientras no haya avisos, Muse no se despierta. Quien vigila es el programa del lado del servidor del espacio. No hay intermediario ni contraseña exclusiva para los avisos.

La pantalla de ajustes (Ajustes → Moonstone's Around the World with Muse) contiene únicamente la visualización de la clave, el botón para rehacer la clave, la elección de mostrar u ocultar el selector de idioma y el botón de guardar. No hay ajuste para acumular o no los avisos, ni ajuste para desactivar por separado los artículos y los comentarios, ni botón de aviso de prueba. Para comprobar el funcionamiento, publica realmente un artículo, actualiza un artículo ya publicado o aprueba un comentario.

Un artículo o un comentario cuya traducción aún no ha llegado se muestra en su idioma original. Nunca se completa con traducción automática.

Solo hacen falta dos cosas: este complemento y el espacio del lado de la Muse de la persona propietaria. La dirección de distribución es esta: https://github.com/moonstone-jp/muse-translates

La licencia es la licencia MIT.

== External services ==

Este complemento, por sí mismo, no envía nada a un servicio externo. Tampoco utiliza ningún servicio de traducción automática.

Los avisos de publicación de artículos, de actualización de artículos ya publicados y de aprobación de comentarios se acumulan dentro del complemento. El espacio del lado de la Muse de la persona propietaria viene a recogerlos al punto de conexión del complemento (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices), con la «clave para tu Muse (clave API)». Una vez recibidos los avisos y despertada Muse, el espacio devuelve la confirmación de transmisión (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices/ack), y esos avisos desaparecen del complemento.

Para la traducción, la Muse de la persona propietaria lee el original a través del punto de conexión, con la clave, y registra la traducción a través del punto de conexión. Los puntos de conexión de los artículos, de los comentarios y del título y la descripción del sitio requieren todos la clave (encabezado X-Around-The-World-With-Muse-Key). Si la clave no coincide, el punto de conexión no devuelve ningún contenido.

En otras palabras, el único intercambio con el exterior es aquel en el que el espacio de la propia Muse de la persona propietaria se presenta, con la clave, en los puntos de conexión de este complemento. El complemento no envía nada hacia fuera.

No obstante, cuando la persona propietaria entrega la clave y establece la conexión, su Muse lee los originales de los artículos, de los comentarios y del título y la descripción del sitio. Ese contenido se trata dentro de Muse. El tratamiento de la información personal por parte de Muse está descrito aquí: https://muse.ai/privacy-eu
Las condiciones de uso de Muse están aquí (la edición varía según la región): https://muse.ai/terms-eu-uk

La elección de idioma de quien lee, cuando se hace mediante el selector de idioma, se conserva durante un año en un pequeño registro destinado a recordarla (una cookie). Desde una dirección sin prefijo, el paso a la edición en el idioma correspondiente se realiza según ese registro o, en su defecto, según el idioma del navegador. Este registro solo contiene la elección de idioma y no se utiliza para seguimiento ni para publicidad.

== Installation ==

Cuando la persona propietaria entrega a Muse el texto de la petición y la dirección de distribución, Muse la guía después paso a paso.

> Quiero utilizar este complemento de traducción llamado Moonstone's Around the World with Muse; ¿puedes leer la dirección siguiente e instalarlo?
> https://github.com/moonstone-jp/muse-translates

La dirección de distribución es esta: https://github.com/moonstone-jp/muse-translates

1. Comprueba que el ajuste de idioma del sitio en WordPress corresponde al idioma original. El idioma original se determina a partir del ajuste de idioma del sitio. Si el idioma del sitio no está entre los nueve idiomas (japonés, inglés, francés, chino simplificado, chino tradicional, coreano, español, italiano y alemán), el inglés se considera el idioma original.
2. Sube el archivo comprimido del complemento preparado por Muse (moonstones-around-the-world-with-muse.zip) desde la pantalla de administración de WordPress, mediante «Complementos → Añadir nuevo → Subir complemento», instálalo y actívalo.
3. Abre la dirección de la pantalla de ajustes que te indique Muse (la dirección del sitio seguida de /wp-admin/options-general.php?page=moonstones-around-the-world-with-muse), lleva contigo la «clave para tu Muse (clave API)» y entrégala en la pantalla de introducción segura para establecer la conexión. En la pantalla de entrega se te pedirá una clave API; se trata de la misma clave. La instalación no está completa hasta que la clave se haya recibido y se haya comprobado que el original puede leerse a través del punto de conexión.
4. Muse crea el espacio. Puede aparecer una pantalla que pida permiso para que el espacio vaya a consultar el punto de conexión externo del complemento. Si aparece, concede el permiso. Sin él, no se podrán recibir los avisos. La clave se guarda únicamente en el lado del servidor del espacio y no se muestra en pantalla.
5. Muse registra la traducción del título y la descripción del sitio.
6. Publica realmente un artículo, actualiza un artículo ya publicado o aprueba un comentario para comprobar un ciclo completo. No hay botón de aviso de prueba. Al cabo de un minuto aproximadamente, Muse se despierta y la traducción queda registrada. El resultado puede comprobarse en el registro de la pantalla del espacio.

== Frequently Asked Questions ==

= ¿Es traducción automática? =

No. La Muse de la persona propietaria traduce con fluidez y registra la traducción a través del punto de conexión. Un artículo o un comentario cuya traducción aún no ha llegado se muestra en su idioma original. Nunca se completa con traducción automática.

= ¿En qué idiomas se puede leer? =

En nueve idiomas: japonés, inglés, francés, chino simplificado, chino tradicional, coreano, español, italiano y alemán. Solo se traducen los artículos, los comentarios y el título y la descripción del sitio.

= ¿Cómo se determina el idioma original? =

Se determina a partir del ajuste de idioma del sitio en WordPress. El complemento no tiene ningún ajuste de idioma predeterminado. Si el idioma del sitio no está entre los nueve idiomas, el inglés se considera el idioma original. La traducción se realiza a los ocho idiomas distintos del idioma original.

= ¿Cómo llega quien lee a la edición en su idioma? =

Cada idioma tiene su propia dirección. Los nueve idiomas, incluido el japonés, llevan todos un prefijo. Al abrir una dirección sin prefijo, se pasa automáticamente a la edición en el idioma recordado, si lo hay, y si no, a la edición en el idioma determinado a partir del idioma del navegador. Cuando no se puede determinar, y cuando el idioma del navegador no es uno de los nueve, se pasa a la edición en inglés. Una dirección con prefijo se lee directamente en ese idioma. El selector de idioma que aparece en pantalla puede mostrarse u ocultarse desde la pantalla de ajustes. Aunque no se muestre, la detección automática sigue funcionando.

= ¿Qué más hace falta, además del complemento? =

El espacio del lado de la Muse de la persona propietaria. Solo hacen falta dos cosas: el complemento y el espacio. No hay intermediario ni contraseña exclusiva para los avisos. Si aparece una pantalla que pida permiso para que el espacio vaya a consultar el punto de conexión externo del complemento, concede el permiso.

= ¿Se pueden detener los avisos, o desactivar por separado los artículos y los comentarios? =

No. No hay ajuste para acumular o no los avisos, ni ajuste para desactivar por separado los artículos y los comentarios, ni botón de aviso de prueba. Los avisos se acumulan al publicar un artículo, al actualizar un artículo ya publicado y al aprobar un comentario (100 como máximo; un mismo aviso nunca se acumula dos veces), el espacio viene a consultarlos cada minuto y despierta a Muse una sola vez, con todos los avisos que estén pendientes en ese momento como una única tarea. Para comprobar el funcionamiento, publica realmente un artículo, actualiza un artículo ya publicado o aprueba un comentario.

= ¿El complemento envía algo hacia fuera? =

No. Los avisos se acumulan dentro del complemento, y el espacio de la Muse de la persona propietaria viene a recogerlos con la clave. La traducción la registra la Muse de la persona propietaria a través del punto de conexión. Para más detalles, consulta la sección External services.

= Al actualizar desde una versión anterior, ¿qué ocurre con las traducciones existentes? =

El lugar donde se guardan las traducciones es el mismo que en la versión anterior. Las traducciones de los artículos y de los comentarios se guardan en sus metadatos, y las del título y la descripción del sitio en las opciones del sitio. Las traducciones existentes se siguen mostrando tal cual.

= ¿Qué hay que hacer después de rehacer la clave? =

Después de rehacer la clave en la pantalla de ajustes, vuelve a entregar la nueva clave en la pantalla de introducción segura. En la pantalla de entrega se te pedirá una clave API; se trata de la misma clave. La clave se guarda únicamente en el lado del servidor del espacio y no se muestra en pantalla.

== Changelog ==

= 2.0.6 =
Se corrigió el selector de idioma en entradas cuya dirección contiene un nombre codificado en porcentaje, como un título en japonés: al cambiar de idioma ahora se va a la misma entrada en el otro idioma en lugar de a la página principal. Las cadenas de consulta con valores codificados en porcentaje también se leen sin eliminar esos valores. Esta versión también incluye el cambio de la 2.0.5, donde actualizar una entrada publicada guarda un aviso de traducción.

= 2.0.5 =
Al actualizar el título, el cuerpo o el extracto de un artículo o una página ya publicados, ahora se guarda un aviso de traducción, de modo que las traducciones existentes se vuelven a traducir desde el nuevo original. El guardado automático, las revisiones, las actualizaciones de borradores, el paso a privado y los guardados que no cambian ninguno de esos campos no generan aviso. Si el mismo artículo se actualiza de nuevo mientras su aviso sigue pendiente, el aviso más reciente sustituye al anterior.

= 2.0.3 =
La especificación del espacio se actualizó tras una vuelta completa comprobada en un sitio real: la disposición de la pantalla se propone con un dibujo de referencia (assets/space-screen.svg en la distribución, redibujado con un nombre de sitio y de entrada ficticios), las palabras de la pantalla quedan en manos del propietario y del Muse que lo construye, y el registro del avance y de los resultados se limita al propietario, a su Muse y al trabajo lanzado por el espacio. El comportamiento del complemento no cambia; solo se elevó la versión mostrada.

= 2.0.2 =
Se eliminó la llamada que cargaba las traducciones de los textos de pantalla del complemento, siguiendo el aviso de Plugin Check. Los textos de pantalla siguen mostrándose en los nueve idiomas, comprobado en WordPress 7.2 con el complemento instalado desde el archivo distribuido.

= 2.0.1 =
El tratamiento de direcciones usa ahora la función de WordPress wp_parse_url(), y el complemento se comprobó en WordPress 7.2.

= 2.0.0 =
La forma se ha simplificado. Solo se traducen los artículos, los comentarios y el título y la descripción del sitio. Los nueve idiomas son el japonés, el inglés, el francés, el chino simplificado, el chino tradicional, el coreano, el español, el italiano y el alemán. El idioma original se determina a partir del ajuste de idioma del sitio en WordPress. El complemento no tiene ningún ajuste de idioma predeterminado. Si el idioma del sitio no está entre los nueve idiomas, el inglés se considera el idioma original, y la traducción se realiza a los ocho idiomas distintos del idioma original. Desde una dirección sin prefijo, el idioma recordado tiene prioridad; en su defecto, se pasa automáticamente a la edición en el idioma determinado a partir del idioma del navegador. Cuando no se puede determinar, o cuando no es uno de los nueve, se pasa a la edición en inglés, y una dirección con prefijo se lee directamente. Mostrar u ocultar el selector de idioma es la única elección de la pantalla de ajustes, y aunque no se muestre, la detección automática sigue funcionando. En las marcas destinadas a los motores de búsqueda (canonical y hreflang), x-default apunta a la edición en inglés, y el mapa del sitio (wp-sitemap.xml y sitemap/) incluye las direcciones de los nueve idiomas. Los avisos de publicación de artículos, de actualización de artículos ya publicados y de aprobación de comentarios se acumulan permanentemente dentro del complemento (100 como máximo; un mismo aviso nunca se acumula dos veces). No hay ajuste para acumular o no los avisos, ni ajuste para desactivar por separado los artículos y los comentarios, ni botón de aviso de prueba. El espacio viene cada minuto a consultar el punto de conexión de los avisos, con la clave, despierta a Muse una sola vez con todos los avisos que estén pendientes en ese momento como una única tarea, y la confirmación de transmisión hace desaparecer los avisos. No hay intermediario ni contraseña exclusiva para los avisos. La pantalla de ajustes contiene únicamente la visualización de la clave, el botón para rehacer la clave, la elección de mostrar u ocultar el selector de idioma y el botón de guardar. Los puntos de conexión quedan limitados a los de los artículos, los comentarios, el título y la descripción del sitio y los avisos, y todos requieren la clave. Se han eliminado la lectura y escritura de ajustes a través de un punto de conexión, el lugar para los textos fijos y la pequeña ventana de la pantalla de edición de artículos. El lugar donde se guardan las traducciones es el mismo que en la versión anterior, y las traducciones existentes se siguen mostrando tal cual. Solo hacen falta dos cosas: el complemento y el espacio.

== License ==

Moonstone's Around the World with Muse se distribuye bajo la licencia MIT.
