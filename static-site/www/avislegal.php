<?php
/**
 * Marketing /web/avislegal → shop Legal notice (source of truth).
 * Shop React pages are canonical after FEAT-1706/1708/1709.
 */
header('Location: /legal-notice', true, 301);
exit;
