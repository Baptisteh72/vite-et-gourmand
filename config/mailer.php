<?php
// config/mailer.php
function envoyerEmailNotification(string $destinataire, string $sujet, string $message): bool {
    $headers = [
        'From: Vite & Gourmand <contact@vite-et-gourmand-bordeaux.fr>',
        'Reply-To: contact@vite-et-gourmand-bordeaux.fr',
        'Content-Type: text/plain; charset=UTF-8'
    ];
    // @ évite un warning bloquant si aucun serveur SMTP local n'est démarré
    return @mail($destinataire, $sujet, $message, implode("\r\n", $headers));
}