<?php
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}
function flash_render(): void
{
    if (empty($_SESSION['flash'])) return;
    foreach ($_SESSION['flash'] as $f) {
        echo '<div class="alert alert-' . htmlspecialchars($f['type']) . '" role="alert">' . htmlspecialchars($f['msg']) . '</div>';
    }
    unset($_SESSION['flash']);
}
