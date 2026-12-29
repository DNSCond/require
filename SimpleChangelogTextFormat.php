<?php use function Helpers\normalize_newlines;

require_once "{$_SERVER['DOCUMENT_ROOT']}/require/helpers.php";
require_once "{$_SERVER['DOCUMENT_ROOT']}/require/DT-APi.php";

function parseSimpleChangelogTextFormat(string $string): array
{
    $result = array();
    $item = null;
    $string = normalize_newlines($string);
    if (str_ends_with($string, "\n"))
        $string = substr($string, 0, -1);
    $lines = explode("\n", $string);
    foreach ($lines as $line) {
        if (preg_match('/^--- *(\\d{4})-(\\d{2})-(\\d{2})T(\\d{2}):(\\d{2}):(\\d{2})Z ([a-z0-9A-Z\\-_]+)/',
            $line, $matches)) {
            if (is_array($item)) $result[] = $item;
            // mkdatetime is like gmmktime
            $datetime = mkdatetime(+$matches[4], +$matches[5], +$matches[6], +$matches[2] - 1, +$matches[3], +$matches[1]);
            $item = array('datetime' => $datetime, 'user' => "$matches[7]", 'body' => '');
        } elseif (is_array($item)) {
            $item['body'] .= ($item['body'] !== '' ? "\n" : '') . "$line";
        }
    }
    if (is_array($item)) $result[] = $item;
    return $result;
}
