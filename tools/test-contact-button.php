<?php
/* AF-WEB-GUARD */ if (PHP_SAPI !== 'cli' && !(defined('WP_CLI') && WP_CLI)) { http_response_code(403); exit('Forbidden'); }
/**
 * Tests inc/contact-button.php with WordPress stubbed:
 *     php tools/test-contact-button.php
 */
define('ABSPATH', '/nowhere/');
function add_action() {} function add_filter() {}
require __DIR__ . '/../inc/contact-button.php';

$pass = 0; $fail = 0;
function same($label, $got, $want) { global $pass, $fail;
    if ($got === $want) { $pass++; echo "  OK    $label\n"; }
    else { $fail++; echo "  FAIL  $label\n        got  " . var_export($got, true) . "\n        want " . var_export($want, true) . "\n"; } }
$li = function ($u, $t, $x = '') { return '<li class="elementor-icon-list-item"> <a href="' . $u . '"' . $x . '><span class="elementor-icon-list-text">' . $t . '</span> </a></li>'; };
$wa = 'https://wa.me/1';
$page = function ($in) use ($li) { return '<main>' . $li('/shipping-delivery/', 'Shipping') . '</main><footer><ul>' . $in . '</ul></footer>'; };
$ship = $li('/shipping-delivery/', 'Shipping &amp; Delivery'); $chat = $li('/contact/', 'Live Chat'); $contact = $li('/contact/', 'Contact Us');
$track = $li('/track-your-order/', 'Track Your Order'); $onwa = $li($wa, 'Chat on WhatsApp', ' target="_blank" rel="noopener"');

same('WhatsApp unless told otherwise', af_contact_button(), 'whatsapp');
same('tracking added after shipping, Live Chat on WhatsApp', af_contact_footer($page($contact . $ship . $chat), $wa), $page($contact . $ship . $track . $onwa));
same('run twice, added once', af_contact_footer(af_contact_footer($page($ship . $chat), $wa), $wa), $page($ship . $track . $onwa));
$js = '<script>var u="/track-your-order/"</script>';
same('the address in a script does not count', af_contact_footer($page($ship . $js), $wa), $page($ship . $track . $js));
same('with the chat back, Live Chat is left as it was', af_contact_footer($page($ship . $chat), ''), $page($ship . $track . $chat));
same('a footer without that list is unchanged', af_contact_footer($page($contact), $wa), $page($contact));
same('no footer: unchanged', af_contact_footer($ship, $wa), $ship);

printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
