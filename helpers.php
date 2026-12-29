<?php namespace Helpers;
function cbyte($num): string
{
    $x = array("bytes", "KiB", "MiB", "GiB", "TiB");
    $i = 0;
    while ($num >= 1024) {
        $num = $num / 1024;
        if (is_null($x[++$i])) {
            $i--;
            break;
        }
    }
    return round($num, 4) . "\x20$x[$i]";
}

function htmlspecialchars12(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5);
}

function json_fromArray(mixed $json, bool|int $JSON_PRETTY_PRINT = true): false|string
{
    $options = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
    if (is_int($JSON_PRETTY_PRINT) && $JSON_PRETTY_PRINT >= 0) {
        $options |= JSON_PRETTY_PRINT;
        $json = json_encode($json, $options);
        return preg_replace_callback('/^ +/m', (function (array $matches)
        use ($JSON_PRETTY_PRINT): string {
            return str_repeat(' ', (strlen($matches[0]) / 4) * $JSON_PRETTY_PRINT);
        }), $json);
    } elseif (is_bool($JSON_PRETTY_PRINT) && $JSON_PRETTY_PRINT) {
        $options |= JSON_PRETTY_PRINT;
    }
    return json_encode($json, $options);
}

function normalize_newlines(string $string): string
{
    return str_replace("\r", "\n", str_replace("\r\n", "\n", "$string"));
}

function parseHeaders(string $string, bool $toLowerCase = false): array
{
    $string = normalize_newlines($string);
    $reconstructed = array();
    $headers = array();
    $ended = false;
    foreach (explode("\n", $string) as $line) {
        if ($line === '') {
            if ($ended) {
                $reconstructed[] = '';
            }
            $ended = true;
            continue;
        }
        if ($ended) $reconstructed[] = $line; else {
            [$name, $value] = explode(':', $line, 2);
            if (str_starts_with($value, "\x20")) $value = substr($value, 1);
            if ($toLowerCase) $name = strtolower($name);
            if (array_key_exists($name, $headers)) {
                $headers[$name] = "$headers[$name],\x20$value";
            } else {
                $headers[$name] = $value;
            }
        }
    }
    return array('headers' => $headers, 'body' => implode("\n", $reconstructed));
}

function toDataSet(array $array): string
{
    $result = array();
    foreach ($array as $key_ => $item) {
        if (preg_match('/^[a-zA-Z0-9\\-]+$/D', $key = "$key_")) {
            $val = htmlspecialchars12("$item");
            $result[] = "data-$key='$val'";
        }
    }
    return implode("\x20", $result);
}

namespace Helpers\Getters;

function readJSON(string $path): mixed
{
    $file = file_get_contents($path);
    if (is_string($file)) return json_decode($file, true);
    return null;
}

function isPresent(array $current, array $properties): bool
{
    /** @noinspection DuplicatedCode */
    foreach ($properties as $property) {
        if (!is_array($current)) return false;
        elseif ((null) === ($property)) return false;
        if (!is_string($property)) return false;
        if (array_key_exists($property, $current)) {
            $current = $current[$property];
        } else return false;
    }
    return true;
}

function getThingOrNull(array $current, array $properties): mixed
{
    /** @noinspection DuplicatedCode */
    foreach ($properties as $property) {
        if (!is_array($current)) return null;
        elseif ((null) === ($property)) return null;
        if (!is_string($property)) return null;
        if (array_key_exists($property, $current)) {
            $current = $current[$property];
        } else return null;
    }
    return $current;
}

namespace Helpers\Mime;

function sort_mimetypes(): array
{
    if (!array_key_exists('HTTP_ACCEPT', $_SERVER)) {
        return array();
    }
    /** @noinspection PhpPipeOperatorCanBeUsedInspection */
    $acceptableTypes = array_map('trim', explode(',', strtolower("{$_SERVER['HTTP_ACCEPT']}")));
    usort($acceptableTypes, function ($a, $b) use ($acceptableTypes) {
        $qA = getQualityFactor($a, $acceptableTypes);
        $qB = getQualityFactor($b, $acceptableTypes);
        return $qB <=> $qA;
    });
    return array_map(function ($item) {
        return preg_replace(' /;.+/', '', "$item");
    }, $acceptableTypes);
}

function get_accept_mimetype(array $mimeTypes, bool $Strict_exact_match = false): ?string
{
    // Parse the Accept header into an array of acceptable mime types
    $acceptableTypes = sort_mimetypes();
    $mimeTypes = array_map('strtolower', $mimeTypes);
    // Sort the mime types array based on the "q" parameter (quality factor)
    usort($mimeTypes, function ($a, $b) use ($acceptableTypes) {
        $qA = getQualityFactor($a, $acceptableTypes);
        $qB = getQualityFactor($b, $acceptableTypes);

        // Compare quality factors (higher is better)
        return $qB <=> $qA;
    });
    // Check if any of the acceptable mime types match the provided array
    $image_ = null;
    $image_AnyAllowed = false;
    foreach ($acceptableTypes as $acceptableType) {
        if (in_array($acceptableType, $mimeTypes)) {
            return $acceptableType;
        } else if ($acceptableType === ' */*' && !$Strict_exact_match) {
            return $mimeTypes[0];
        }
        if (!$Strict_exact_match)
            if ($image_ === null && preg_match('/^image\\/(?!\\*)/', $acceptableType)) {
                $image_ = $acceptableType;
            } elseif (str_starts_with($acceptableType, 'image/*')) {
                $image_AnyAllowed = true;
            }
    }
    if ($image_AnyAllowed && $image_ !== null && !$Strict_exact_match) {
        return $image_;
    }
    // No acceptable mime type found
    return null;
}

function getQualityFactor(string $mime, array $acceptableTypes): float
{
    // Extract the "q" parameter from the mime type (if present)
    preg_match('/;q=([0-9.]+)/', $mime, $matches);
    $q = isset($matches[1]) ? (float)$matches[1] : 1.0;

    // Check if the mime type is in the acceptable types array
    return in_array($mime, $acceptableTypes) ? $q : 0.0;
}

namespace Helpers\Base64Url;

function base64UrlEncode(string $data): string
{
    /** @noinspection PhpPipeOperatorCanBeUsedInspection */
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode(string $data): string|false
{
    if (str_contains($data, '/') || str_contains($data, '+')) return false;
    return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 3 - (3 + strlen($data)) % 4), true);
}
