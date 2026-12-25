<?php
declare(strict_types=1);

/** Lectura y escritura de fichas (usado por el registro público y el admin). */
final class ProfileService
{
    public const MAX_CONTACTS = 3;

    /** Ficha completa en la misma forma que el array del prototipo (profile.php). */
    public static function load(array $row): array
    {
        $id = (int) $row['id'];
        $type = Db::one('SELECT * FROM profile_types WHERE id = ?', [$row['type_id']]);
        $tags = Db::all('SELECT ct.label, ct.symbol FROM profile_conditions pc JOIN condition_types ct ON ct.id = pc.condition_id WHERE pc.profile_id = ? ORDER BY ct.sort_order', [$id]);
        $contacts = Db::all('SELECT * FROM profile_contacts WHERE profile_id = ? ORDER BY position', [$id]);
        $medical = [];
        foreach (Db::all('SELECT f.id, f.label, COALESCE(m.value, \'\') AS value FROM medical_fields f LEFT JOIN profile_medical m ON m.field_id = f.id AND m.profile_id = ? WHERE f.is_active = 1 AND f.applies_to IN (\'all\', ?) ORDER BY f.sort_order', [$id, $type['subject']]) as $f) {
            $medical[$f['label']] = $f['value'];
        }
        return [
            'id' => $id, 'demo' => (bool) $row['is_demo'], 'name' => $row['full_name'], 'short_name' => $row['short_name'],
            'initials' => $row['initials'], 'comfort' => (string) $row['comfort'], 'reviewed_at' => $row['reviewed_at'] ? date('d/m/Y', strtotime($row['reviewed_at'])) : '',
            'emergency_phone' => (string) $row['emergency_phone'], 'tags' => $tags, 'contacts' => $contacts, 'medical' => $medical,
            'token' => $row['public_token'], 'status' => $row['status'], 'type' => $type,
        ];
    }

    /**
     * Valida el formulario de ficha. Devuelve [datos, errores].
     * @param array $in $_POST
     */
    public static function validate(array $in): array
    {
        $err = [];
        $typeId = (int) ($in['type_id'] ?? 1);
        if (!Db::val('SELECT 1 FROM profile_types WHERE id = ? AND is_active = 1', [$typeId])) { $err[] = 'Tipo de ficha inválido.'; $typeId = 1; }
        $name = clean_line((string) ($in['full_name'] ?? ''));
        $short = clean_line((string) ($in['short_name'] ?? ''));
        if ($name === '') { $err[] = 'El nombre completo de la persona es obligatorio.'; }
        if ($short === '') { $short = explode(' ', $name)[0]; }

        $contacts = [];
        foreach (range(1, self::MAX_CONTACTS) as $i) {
            $cn = clean_line((string) ($in["c{$i}_name"] ?? ''));
            $cp = clean_line((string) ($in["c{$i}_phone"] ?? ''));
            if ($cn === '' && $cp === '') { continue; }
            $phone = normalize_phone($cp);
            if ($cn === '' || !$phone) { $err[] = "Contacto $i: nombre y un teléfono válido son obligatorios."; continue; }
            $mail = trim((string) ($in["c{$i}_email"] ?? ''));
            if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) { $err[] = "Contacto $i: correo inválido."; $mail = ''; }
            $contacts[] = ['name' => $cn, 'relationship' => mb_substr(clean_line((string) ($in["c{$i}_rel"] ?? '')), 0, 40) ?: 'familiar', 'phone' => $phone, 'email' => $mail ?: null];
        }
        if (!$contacts) { $err[] = 'Debes indicar al menos un contacto de familia.'; }

        $emergency = trim((string) ($in['emergency_phone'] ?? ''));
        if ($emergency !== '') {
            $emergency = preg_replace('/[^\d+]/', '', $emergency) ?? '';
            if (strlen($emergency) < 3 || strlen($emergency) > 16) { $err[] = 'Número de emergencias inválido.'; }
        }
        $birth = trim((string) ($in['birth_date'] ?? ''));
        if ($birth !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth)) { $err[] = 'Fecha de nacimiento inválida.'; }

        $data = [
            'type_id' => $typeId, 'full_name' => mb_substr($name, 0, 160), 'short_name' => mb_substr($short, 0, 60), 'initials' => initials($name),
            'birth_date' => $birth ?: null, 'comfort' => clean_text((string) ($in['comfort'] ?? '')) ?: null,
            'emergency_phone' => $emergency ?: null,
        ];
        $conditions = array_map('intval', (array) ($in['conditions'] ?? []));
        $medical = [];
        foreach ((array) ($in['medical'] ?? []) as $fid => $val) {
            if (is_string($val) && clean_text($val) !== '') { $medical[(int) $fid] = clean_text($val); }
        }
        return [$data, $contacts, $conditions, $medical, $err];
    }

    /** Guarda ficha + condiciones + contactos + campos médicos en una transacción. */
    public static function save(?int $id, int $customerId, array $data, array $contacts, array $conditions, array $medical): int
    {
        $pdo = Db::pdo();
        $own = !$pdo->inTransaction();   // admite ser llamado dentro de otra transacción
        if ($own) { $pdo->beginTransaction(); }
        try {
            if ($id) {
                Db::update('profiles', $data, 'id = ?', [$id]);
            } else {
                $id = Db::insert('profiles', $data + ['customer_id' => $customerId, 'public_token' => Billing::tokenForProfile(), 'status' => 'draft']);
            }
            $subject = Db::val('SELECT subject FROM profile_types WHERE id = ?', [$data['type_id'] ?? Db::val('SELECT type_id FROM profiles WHERE id = ?', [$id])]) ?: 'person';
            Db::run('DELETE FROM profile_conditions WHERE profile_id = ?', [$id]);
            foreach (array_unique($conditions) as $cid) {
                if (Db::val('SELECT 1 FROM condition_types WHERE id = ? AND applies_to IN (\'all\', ?)', [$cid, $subject])) { Db::insert('profile_conditions', ['profile_id' => $id, 'condition_id' => $cid]); }
            }
            Db::run('DELETE FROM profile_contacts WHERE profile_id = ?', [$id]);
            foreach (array_values($contacts) as $i => $c) {
                Db::insert('profile_contacts', ['profile_id' => $id, 'position' => $i + 1, 'name' => $c['name'], 'relationship' => $c['relationship'],
                    'phone' => $c['phone'], 'phone_display' => phone_display($c['phone']), 'email' => $c['email']]);
            }
            Db::run('DELETE FROM profile_medical WHERE profile_id = ?', [$id]);
            foreach ($medical as $fid => $val) {
                if (Db::val('SELECT 1 FROM medical_fields WHERE id = ? AND applies_to IN (\'all\', ?)', [$fid, $subject])) { Db::insert('profile_medical', ['profile_id' => $id, 'field_id' => $fid, 'value' => $val]); }
            }
            if ($own) { $pdo->commit(); }
            return $id;
        } catch (Throwable $e) {
            if ($own) { $pdo->rollBack(); }
            throw $e;
        }
    }

    /** Valores para repoblar el formulario de edición. */
    public static function formValues(int $id): array
    {
        $p = Db::one('SELECT * FROM profiles WHERE id = ?', [$id]) ?? [];
        $v = $p;
        $v['conditions'] = array_column(Db::all('SELECT condition_id FROM profile_conditions WHERE profile_id = ?', [$id]), 'condition_id');
        foreach (Db::all('SELECT * FROM profile_contacts WHERE profile_id = ? ORDER BY position', [$id]) as $c) {
            $i = $c['position'];
            $v["c{$i}_name"] = $c['name']; $v["c{$i}_rel"] = $c['relationship']; $v["c{$i}_phone"] = $c['phone']; $v["c{$i}_email"] = $c['email'];
        }
        $v['medical'] = array_column(Db::all('SELECT field_id, value FROM profile_medical WHERE profile_id = ?', [$id]), 'value', 'field_id');
        return $v;
    }
}
