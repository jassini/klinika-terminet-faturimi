<?php
// Ngarkon klasat sipas hapësirës së emrave:
// Klinika\Business\Terminet\Termin  ->  src/business/terminet/Termin.php
spl_autoload_register(function (string $klasa): void {
    $prefiksi = 'Klinika\\';
    if (!str_starts_with($klasa, $prefiksi)) {
        return;
    }
    $pjeset = explode('\\', substr($klasa, strlen($prefiksi)));
    $emri = array_pop($pjeset);
    $dosja = $pjeset ? strtolower(implode('/', $pjeset)) . '/' : '';
    $shtegu = __DIR__ . '/' . $dosja . $emri . '.php';
    if (is_file($shtegu)) {
        require $shtegu;
    }
});
