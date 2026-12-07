<?php
/**
 * Marketing /web/privacitat → shop Privacy policy (source of truth).
 * Shop React pages are canonical after FEAT-1706/1708/1709.
 */
header('Location: /privacy-policy', true, 301);
exit;
