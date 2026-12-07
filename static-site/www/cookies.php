<?php
/**
 * Marketing /web/cookies → shop Cookie policy (source of truth).
 * Shop React pages are canonical after FEAT-1706/1708/1709.
 * Removes obsolete browse-as-consent copy from the 2021 static page.
 */
header('Location: /cookies', true, 301);
exit;
