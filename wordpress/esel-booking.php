<?php
/**
 * Plugin Name: Esel Booking (Simple)
 * Description: Einfaches Terminformular mit Speicherung als Custom Post Type + E-Mail-Benachrichtigung. Shortcode: [esel_booking]
 * Version: 1.0.0
 * Author: You
 */

if (!defined('ABSPATH')) exit;

// --- 1) Custom Post Type für Buchungen ---
add_action('init', function () {
    register_post_type('esel_booking', [
        'label' => 'Buchungen',
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-calendar-alt',
        'supports' => ['title', 'custom-fields'],
    ]);
});

// --- 2) Shortcode: [esel_booking] ---
add_shortcode('esel_booking', function ($atts) {
    $services = [
        'Hofbesuch (3h / 75€)',
        'Schnuppertour (3h / 75€)',
        'Halbtagestour (4h / 100€)',
        'Tagestour (7–8h / 200€)',
    ];

    $ok = isset($_GET['booking']) && $_GET['booking'] === 'ok';
    ob_start();
    if ($ok) {
        echo '<div class="notice-success" style="padding:12px;border:1px solid #cce5cc;background:#eef9ee;margin-bottom:16px">
                Danke! Wir haben deine Anfrage erhalten und melden uns bald.
              </div>';
    }
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:520px">
        <?php wp_nonce_field('esel_booking_submit', 'esel_booking_nonce'); ?>
        <input type="hidden" name="action" value="esel_booking_submit">

        <label>Dein Name*<br>
            <input type="text" name="name" required style="width:100%;padding:10px;margin:6px 0;">
        </label>

        <label>E-Mail*<br>
            <input type="email" name="email" required style="width:100%;padding:10px;margin:6px 0;">
        </label>

        <label>Leistung*<br>
            <select name="service" required style="width:100%;padding:10px;margin:6px 0;">
                <option value="" disabled selected>Bitte wählen…</option>
                <?php foreach ($services as $s): ?>
                    <option value="<?php echo esc_attr($s); ?>"><?php echo esc_html($s); ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Wunschtermin*<br>
            <input type="date" name="date" required style="width:100%;padding:10px;margin:6px 0;">
        </label>

        <label>Personen (ab 10 J.)*<br>
            <input type="number" name="persons" min="1" value="1" required style="width:100%;padding:10px;margin:6px 0;">
        </label>

        <label>Nachricht (optional)<br>
            <textarea name="message" rows="4" style="width:100%;padding:10px;margin:6px 0;"></textarea>
        </label>

        <button type="submit" style="padding:12px 16px;cursor:pointer;">Anfrage senden</button>
    </form>
    <?php
    return ob_get_clean();
});

// --- 3) Verarbeitung ---
add_action('admin_post_nopriv_esel_booking_submit', 'esel_booking_handle');
add_action('admin_post_esel_booking_submit', 'esel_booking_handle');

function esel_booking_handle() {
    if (!isset($_POST['esel_booking_nonce']) || !wp_verify_nonce($_POST['esel_booking_nonce'], 'esel_booking_submit')) {
        wp_die('Ungültige Anfrage.');
    }

    // Felder sicher einlesen
    $name    = sanitize_text_field($_POST['name'] ?? '');
    $email   = sanitize_email($_POST['email'] ?? '');
    $service = sanitize_text_field($_POST['service'] ?? '');
    $date    = sanitize_text_field($_POST['date'] ?? '');
    $persons = (int)($_POST['persons'] ?? 1);
    $message = sanitize_textarea_field($_POST['message'] ?? '');

    if (!$name || !$email || !$service || !$date || $persons < 1) {
        wp_die('Bitte alle Pflichtfelder ausfüllen.');
    }

    // Buchung speichern
    $post_id = wp_insert_post([
        'post_type'   => 'esel_booking',
        'post_status' => 'publish',
        'post_title'  => sprintf('%s – %s (%s Personen) – %s', $name, $service, $persons, $date),
        'meta_input'  => [
            'name'    => $name,
            'email'   => $email,
            'service' => $service,
            'date'    => $date,
            'persons' => $persons,
            'message' => $message,
        ],
    ]);

    // E-Mail an Admin (Empfänger ggf. anpassen)
    $to      = get_option('admin_email');
    $subject = 'Neue Termin-Anfrage (Eselwege)';
    $body    = "Name: $name\nE-Mail: $email\nLeistung: $service\nDatum: $date\nPersonen: $persons\n\nNachricht:\n$message";
    wp_mail($to, $subject, $body, ['Reply-To: ' . $email]);

    // Zurück auf die Seite mit Erfolgsmeldung
    $redirect = wp_get_referer() ? add_query_arg('booking', 'ok', wp_get_referer()) : home_url('/');
    wp_safe_redirect($redirect);
    exit;
}
