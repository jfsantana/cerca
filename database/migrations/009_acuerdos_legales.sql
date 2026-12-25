-- 009 · Acuerdos legales versionados (términos, privacidad, uso aceptable, datos sensibles) y registro de aceptaciones por cliente.
SET NAMES utf8mb4;
CREATE TABLE legal_documents (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  version SMALLINT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  published_by INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_legal_code_version (code, version),
  KEY idx_legal_current (code, is_current)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE legal_acceptances (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  document_id INT UNSIGNED NOT NULL,
  accepted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  body_sha256 CHAR(64) NOT NULL,
  ip_hash CHAR(64) NULL,
  user_agent VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_accept (customer_id, document_id),
  KEY fk_accept_doc (document_id),
  CONSTRAINT fk_accept_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
  CONSTRAINT fk_accept_doc FOREIGN KEY (document_id) REFERENCES legal_documents (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO legal_documents (code, version, title, body, is_current) VALUES ('terms', 1, 'Términos y Condiciones de Uso del Servicio', 'Estos Términos y Condiciones regulan la relación entre {{empresa}} («la Empresa», «nosotros») y la persona natural o jurídica que registra una o más fichas en CERCA («el Titular», «tú»). Al marcar la casilla de aceptación, registrarte o usar el servicio, declaras que leíste y aceptas estos Términos, la Política de Uso Aceptable, la Política de Privacidad y el Consentimiento para Datos Sensibles. Si no estás de acuerdo con alguno, no uses el servicio.

# 1. Qué es CERCA y qué NO es
CERCA es un servicio de pago anual que publica una ficha de identificación y contacto, accesible mediante un tag NFC, un enlace o un código QR, para que quien encuentre a una persona o mascota pueda comunicarse con sus contactos.
- CERCA NO es un servicio médico, de emergencias, de rescate, de seguridad, de vigilancia, de rastreo ni de geolocalización. No localiza personas ni mascotas.
- CERCA NO sustituye el cuidado, la supervisión ni la responsabilidad del Titular o de los adultos responsables de la persona o mascota, ni a los organismos de emergencia competentes.
- No garantizamos que alguien encuentre, escanee o lea el tag, que el dispositivo de esa persona tenga NFC o conexión a internet, que llame a los contactos, ni ningún resultado concreto (localización, auxilio, atención médica o recuperación).
- La información de salud y cualquier otro dato de la ficha los suministra el Titular. La Empresa no los verifica, no los valida con ningún profesional y no constituyen historia clínica ni diagnóstico. Cuando un dato no se informa, la ficha muestra «Pendiente de confirmar», nunca una afirmación como «sin alergias».

# 2. Aceptación por medios electrónicos y capacidad
La aceptación por medios electrónicos tiene plena validez conforme a la Ley sobre Mensajes de Datos y Firmas Electrónicas. Para probar tu aceptación conservamos la fecha y hora, la versión y una huella (hash) del texto aceptado, y una huella no reversible de tu conexión. Aceptas que estos registros constituyen prueba suficiente de tu consentimiento.
Declaras ser mayor de 18 años y plenamente capaz. Si actúas en nombre de una persona jurídica, declaras tener poder suficiente para obligarla.

# 3. Declaraciones y garantías del Titular
Al registrar cada ficha declaras y garantizas que:
- Eres la persona a quien corresponde la ficha, o su padre, madre, representante legal, tutor o curador, o cuentas con autorización expresa, vigente y comprobable de quien tiene derecho a darla.
- La información es veraz, completa en lo que decides publicar y estará actualizada. Te comprometes a corregirla de inmediato cuando cambie.
- Tienes derecho a publicar los datos, textos e imágenes que incluyes, y las personas de contacto que indiques saben que figuran en la ficha y están de acuerdo.
- Conservarás el tag y el enlace de la ficha y avisarás sin demora si se pierden, se roban o se comparten por error, para que podamos retirarlos o regenerarlos.
- Cumplirás estos Términos y la Política de Uso Aceptable.

# 4. Contenido de la ficha y exposición pública
La ficha es de acceso público para cualquier persona que tenga el tag, el enlace o el código QR, sin clave ni verificación. Tú decides qué datos incluyes y debes publicar solo lo necesario. No solicitamos dirección de casa ni documentos de identidad de la persona de la ficha, y te recomendamos no incluirlos.
Aceptas que cualquier tercero que acceda verá lo que publicaste y que la Empresa no controla ni responde por el uso que ese tercero haga de la información, ni por la pérdida, robo, copia o extravío de un tag o enlace.

# 5. Paquetes, precios, pago y renovación
- El servicio se contrata por paquetes anuales de publicación y mantenimiento, con los precios y condiciones publicados en el sitio al momento de contratar. Algunos paquetes se cobran por ficha. El precio contratado se mantiene durante el periodo pagado y la renovación se cobra al precio vigente.
- Todo registro nuevo queda «En espera por activación». La Empresa revisa el registro, te envía las instrucciones de pago por los canales oficiales y activa la ficha cuando verifica el pago. No hagas pagos por canales distintos a los indicados por la Empresa.
- Al vencer el paquete hay un periodo de gracia, indicado en cada plan. Cumplido ese periodo sin renovar, las fichas del paquete se suspenden y dejan de ser públicas.
- Una vez activado el paquete no hay reembolsos, salvo lo que establezca una norma imperativa. Los artículos físicos personalizados no son reembolsables, salvo defecto de fabricación comprobado.
- Los impuestos, comisiones bancarias y diferencias cambiarias de tu medio de pago son de tu cargo.
- Los artículos físicos (llavero, pulsera, medalla u otros) se envían a la dirección que indiques. Los plazos son estimados y el riesgo de transporte se rige por la empresa de envío. Eres responsable de que la dirección sea correcta.

# 6. Disponibilidad y cambios del servicio
El servicio se presta «tal cual» y «según disponibilidad». Puede interrumpirse por mantenimiento, fallas de proveedores (alojamiento, internet, energía, correo, mensajería), ataques informáticos, caso fortuito o fuerza mayor. Podemos mejorar, modificar o retirar funciones, y te avisaremos de los cambios importantes.

# 7. Limitación de responsabilidad
En la máxima medida permitida por la ley:
- La Empresa no responde por daños indirectos, lucro cesante, pérdida de oportunidad ni por daños derivados de hechos de terceros.
- La Empresa no responde por actos u omisiones de quien escanee o encuentre el tag, por la imposibilidad de lectura del tag o de acceso a la ficha, por datos incorrectos, incompletos o desactualizados, por decisiones tomadas con base en la ficha, ni por accesos derivados de que el Titular comparta el enlace o el tag.
- La responsabilidad total y acumulada de la Empresa frente al Titular, por cualquier causa, no excederá el monto efectivamente pagado por el Titular por el paquete involucrado durante los 12 meses anteriores al hecho que originó el reclamo.
- Nada de lo anterior excluye la responsabilidad que la ley no permita excluir, ni los derechos irrenunciables del Titular o de la persona de la ficha.

# 8. Indemnidad
El Titular mantendrá indemne a la Empresa, a sus socios, administradores, empleados y proveedores frente a cualquier reclamo, daño, multa, costo y honorario profesional derivado de: (a) información falsa, incompleta o desactualizada; (b) falta de autorización o de representación respecto de la persona de la ficha, sus contactos o las imágenes publicadas; (c) incumplimiento de estos Términos o de la Política de Uso Aceptable; (d) uso indebido del servicio o del tag.

# 9. Suspensión y terminación
La Empresa puede revisar una ficha antes de activarla y puede rechazarla, suspenderla o retirarla, sin reembolso, ante incumplimiento de estos Términos, información falsa, indicios de fraude, riesgo para una persona, orden de autoridad competente o uso contrario a la ley.
El Titular puede pedir la baja de una ficha o de su cuenta en cualquier momento escribiendo a {{correo}}. La baja no genera reembolso del periodo ya pagado. Con la baja la ficha deja de ser pública y los datos se tratan conforme a la Política de Privacidad.

# 10. Propiedad intelectual
El software, la marca CERCA, los diseños y los textos del servicio pertenecen a la Empresa o a sus licenciantes. Te otorgamos una licencia limitada, personal, revocable y no exclusiva para usar el servicio mientras tu paquete esté vigente. Tú conservas la titularidad de los datos que publicas y nos autorizas a alojarlos, procesarlos y mostrarlos en la ficha para prestarte el servicio.

# 11. Comunicaciones
Aceptas recibir por correo, WhatsApp o SMS los avisos de registro, cobro, vencimiento, envío y, si lo activas, de escaneo de la ficha. Es tu responsabilidad mantener actualizados tus datos de contacto. Las comunicaciones enviadas a los datos que registraste se consideran recibidas.

# 12. Cambios a estos Términos
Podemos actualizar estos Términos. Publicaremos la nueva versión en el sitio y, para seguir usando tu cuenta, te pediremos aceptarla. Las versiones anteriores y tu aceptación de cada una quedan archivadas.

# 13. Disposiciones generales
- Si una cláusula resultara nula o inaplicable, las demás conservan su validez.
- La falta de ejercicio de un derecho no implica renuncia a él.
- La Empresa puede ceder este contrato a quien la suceda en el servicio. El Titular no puede cederlo sin autorización escrita.
- Estos Términos, junto con las políticas que se mencionan en ellos, son el acuerdo completo entre las partes sobre el servicio.

# 14. Ley aplicable y solución de controversias
Estos Términos se rigen por las leyes de la República Bolivariana de Venezuela. Antes de acudir a un tribunal, las partes intentarán resolver cualquier diferencia de buena fe mediante comunicación escrita a {{correo}}, durante un plazo de 30 días continuos. Si no se resuelve, se someten a los tribunales competentes de la República Bolivariana de Venezuela.

# 15. Contacto
{{empresa}} · {{correo}} · {{sitio}}', 1);
INSERT INTO legal_documents (code, version, title, body, is_current) VALUES ('privacy', 1, 'Política de Privacidad y Tratamiento de Datos Personales', 'En {{empresa}} tratamos datos de salud de personas, incluidos menores de edad, por eso nos tomamos la privacidad con la máxima seriedad. Esta política explica qué datos tratamos, para qué, quién puede verlos y cómo ejercer tus derechos. Se interpreta conforme a la Constitución de la República Bolivariana de Venezuela (en particular su artículo 28 sobre el acceso a los datos personales y su rectificación), la Ley Orgánica para la Protección de Niños, Niñas y Adolescentes, la Ley sobre Mensajes de Datos y Firmas Electrónicas y demás normas aplicables.

# 1. Responsable del tratamiento
El responsable es {{empresa}}, titular del servicio CERCA. Contacto para asuntos de privacidad: {{correo}}.

# 2. Datos que tratamos
- Datos del Titular (quien contrata): nombre, correo, teléfono y WhatsApp, ciudad, datos de facturación, canal de contacto preferido, dirección de envío si pides artículos físicos y, si decides darlo, documento de identidad.
- Datos de la ficha: nombre, edad o fecha de nacimiento, tipo (persona o mascota), condiciones especiales, información de salud (alergias, medicación, condiciones médicas, indicaciones de ayuda), mensajes e instrucciones, contactos de emergencia y, si el Titular lo decide, otros datos que escriba. No pedimos dirección de casa ni documentos de la persona de la ficha.
- Datos de terceros: nombre, relación, teléfono y correo de los contactos de emergencia que el Titular indica.
- Datos técnicos: cada vez que alguien abre la ficha registramos fecha y hora, una huella no reversible de su conexión (no guardamos la IP en claro) y, cuando aplica, la unidad NFC que se leyó. No recogemos la ubicación exacta de quien escanea.
- Evidencias de aceptación: fecha, hora, versión y huella del texto que aceptaste, y huella de tu conexión.

# 3. Para qué usamos los datos
- Crear y mantener tus fichas y publicarlas en el enlace de cada una.
- Gestionar el registro, la activación, los cobros, las renovaciones y el envío de artículos.
- Avisarte de cobros, vencimientos, envíos y, si lo activas, cuando alguien abra una ficha.
- Atender consultas, soporte y reclamos.
- Seguridad: prevenir fraude, abuso y accesos no autorizados, y defender a la Empresa ante reclamos.
- Cumplir obligaciones legales y órdenes de autoridades competentes.
No usamos los datos de salud para publicidad ni perfiles comerciales, y no vendemos datos personales.

# 4. Base del tratamiento
Tratamos tus datos con tu consentimiento libre, expreso e informado (en especial para los datos de salud y de menores), para ejecutar el contrato que celebras con nosotros, para cumplir obligaciones legales y para proteger intereses legítimos de seguridad. Puedes retirar tu consentimiento en cualquier momento, con las consecuencias descritas en el punto 8.

# 5. Quién puede ver los datos
- Cualquier persona que tenga el tag, el enlace o el QR de una ficha activa puede ver lo que el Titular publicó en ella. Esto es esencial para el servicio: si no quieres que un dato sea visible para cualquiera, no lo incluyas.
- El personal autorizado de la Empresa accede a los datos solo para prestar el servicio, con acceso por roles y registro de acciones.
- Proveedores que nos ayudan a operar (alojamiento, correo electrónico, mensajería), que solo pueden usar los datos para ese fin.
- Autoridades, cuando una norma o una orden competente lo exija.

# 6. Transferencias internacionales
Algunos proveedores pueden almacenar o procesar datos fuera de Venezuela. Al aceptar esta política autorizas esas transferencias, y exigimos a los proveedores medidas de seguridad razonables.

# 7. Conservación
Conservamos los datos mientras el servicio esté activo y el tiempo necesario para gestionar cobros, atender reclamos y cumplir obligaciones legales. Después, o cuando lo solicites, los eliminamos o anonimizamos, salvo los que debamos conservar por ley o para defender a la Empresa en un reclamo.

# 8. Tus derechos
Puedes pedir en cualquier momento acceso a tus datos, su rectificación o actualización, su supresión, la oposición a un tratamiento o el retiro de tu consentimiento, escribiendo a {{correo}} desde el correo con el que te registraste. Podemos pedirte datos para verificar tu identidad. Responderemos en un plazo no mayor a 15 días hábiles.
Si retiras tu consentimiento o pides suprimir los datos de una ficha, esa ficha dejará de ser pública y el servicio asociado a ella no podrá continuar, sin reembolso del periodo pagado.

# 9. Seguridad
Aplicamos medidas técnicas y organizativas razonables: conexión cifrada, control de acceso, contraseñas protegidas, huellas no reversibles en lugar de direcciones IP, limitación de intentos y registro de acciones sensibles. Ningún sistema es absolutamente seguro. Si ocurre un incidente que afecte tus datos, te avisaremos cuando la ley lo exija o el riesgo lo amerite.

# 10. Menores de edad y personas bajo representación
Los datos de niños, niñas y adolescentes y de personas que no pueden decidir por sí mismas solo pueden registrarlos sus padres, representantes legales, tutores o curadores, o quien tenga su autorización comprobable. Quien los registra asume la responsabilidad de esa representación. Si detectamos un registro sin autorización, podemos suspender o eliminar la ficha.

# 11. Contactos de emergencia
Si indicas datos de otras personas, declaras que lo hacen con su conocimiento y consentimiento. Esas personas pueden pedirnos que las retiremos de una ficha escribiendo a {{correo}}.

# 12. Cookies
Usamos únicamente cookies técnicas necesarias para mantener tu sesión y proteger los formularios. No usamos cookies de publicidad ni de seguimiento.

# 13. Cambios a esta política
Podemos actualizarla. Publicaremos la nueva versión y te pediremos aceptarla para seguir usando tu cuenta.

# 14. Contacto
{{empresa}} · {{correo}} · {{sitio}}', 1);
INSERT INTO legal_documents (code, version, title, body, is_current) VALUES ('aup', 1, 'Política de Uso Aceptable y Compromisos del Titular', 'Esta política complementa los Términos y Condiciones. Su finalidad es que CERCA se use solo para proteger y ayudar a personas y mascotas, nunca para dañarlas ni para dañar a terceros. Su incumplimiento permite a {{empresa}} suspender o retirar fichas sin reembolso y, si corresponde, informar a las autoridades.

# 1. Usos permitidos
- Identificar a una persona (niño, adulto mayor, adulto o persona con condición especial) o a una mascota que podría necesitar ayuda.
- Facilitar que quien la encuentre contacte rápidamente a sus responsables.
- Informar a quien la encuentre sobre las condiciones que ayuden a asistirla.

# 2. Usos prohibidos
Queda prohibido:
- Registrar a una persona sin su autorización, o sin ser su padre, madre, representante legal, tutor, curador o persona autorizada por ellos.
- Suplantar la identidad de otra persona, o publicar datos falsos, engañosos o de terceros sin su consentimiento.
- Usar la ficha o el tag para vigilar, seguir, localizar o controlar a una persona contra su voluntad, o para acosar, extorsionar, discriminar o intimidar.
- Publicar contenido ilícito, difamatorio, sexual, violento, o que vulnere derechos de menores, de la propiedad intelectual o de la intimidad.
- Compartir el enlace o la ficha en redes sociales, grupos públicos o medios de difusión masiva, o publicar fotos o datos de un menor en ellos.
- Extraer datos del sitio de forma automatizada, intentar acceder a fichas ajenas, probar enlaces, vulnerar la seguridad, saturar el servicio o eludir los controles (captcha, límites de intentos).
- Revender, copiar o reproducir el servicio o los tags sin autorización escrita de la Empresa.
- Usar el servicio para fines ilegales o contrarios a la moral y las buenas costumbres.

# 3. Compromisos del Titular
- Revisar que la ficha sea correcta antes de entregar el tag y mantenerla actualizada.
- Poner en la ficha solo la información necesaria para ayudar.
- Cuidar el tag y el enlace. Si se pierde, se roba o se comparte por error, avisarlo de inmediato a {{correo}} para retirarlo o regenerar el enlace.
- Informar a los contactos de emergencia que figuran en la ficha y mantener sus datos al día.
- Seguir siendo el responsable del cuidado y la supervisión de la persona o mascota. El tag es un apoyo, no un sustituto.

# 4. Compromiso de quien accede a una ficha
Quien abre una ficha lo hace para ayudar. La información es sensible y está protegida: no debe copiarse, difundirse ni usarse para ningún otro fin.

# 5. Revisión, suspensión y denuncia
La Empresa puede revisar las fichas, pedir aclaraciones o comprobantes de representación, y suspender o retirar una ficha cuando haya indicios de incumplimiento. Para reportar una ficha o un uso indebido, escribe a {{correo}}. Colaboraremos con las autoridades competentes cuando corresponda.', 1);
INSERT INTO legal_documents (code, version, title, body, is_current) VALUES ('health', 1, 'Consentimiento para el Tratamiento de Datos Sensibles y Declaración de Representación', 'Para crear la ficha de identificación necesitamos que decidas si publicas datos de salud y otros datos sensibles de una persona, incluidos menores de edad o personas con condición especial. Por su naturaleza, estos datos requieren tu consentimiento expreso, que otorgas al marcar la casilla correspondiente.

# 1. Qué autorizas
Autorizas a {{empresa}} a tratar los datos sensibles que tú decidas incluir en cada ficha (por ejemplo condiciones médicas, alergias, medicación, discapacidad, indicaciones de ayuda) y a mostrarlos en la ficha pública a cualquier persona que tenga el tag, el enlace o el código QR, con la finalidad de que puedan ayudar a la persona o mascota si es encontrada.

# 2. Declaración de representación
Declaras bajo tu responsabilidad que:
- Eres la persona a quien corresponden los datos, o su padre, madre, representante legal, tutor o curador, o cuentas con autorización expresa y vigente de quien puede darla.
- Tienes la facultad de decidir sobre la publicación de esos datos y, en el caso de menores y de personas bajo representación, que lo haces en su interés superior.
- La información que publicas es verídica y, si no la conoces o no estás seguro, la dejarás en blanco: la ficha mostrará «Pendiente de confirmar».

# 3. Voluntad y riesgos
Entiendes y aceptas que:
- Es una decisión voluntaria. Puedes dejar en blanco cualquier campo médico y no incluir ningún dato que no quieras exponer.
- La ficha es pública para quien posea el tag, el enlace o el QR, sin clave. Una vez que alguien la ve, la Empresa no puede controlar el uso que haga de esa información.
- Publicar datos de salud puede exponerlos a terceros con malas intenciones. Aceptas ese riesgo y que la Empresa no responde por el uso indebido que terceros hagan de lo que tú decidiste publicar.
- La información no es validada por la Empresa ni por ningún profesional de la salud, y no sustituye una historia clínica ni la atención médica.

# 4. Revocación
Puedes retirar este consentimiento en cualquier momento escribiendo a {{correo}}. La ficha afectada dejará de ser pública y se tratará conforme a la Política de Privacidad. El retiro no afecta la validez del tratamiento ya realizado, y no da derecho a reembolso del periodo pagado.

# 5. Registro de este consentimiento
Conservamos la fecha y hora, la versión y una huella del texto aceptado, y una huella no reversible de tu conexión, como prueba de que otorgaste este consentimiento.', 1);
DELETE FROM site_content WHERE content_key IN ('legal_privacy', 'legal_terms');
