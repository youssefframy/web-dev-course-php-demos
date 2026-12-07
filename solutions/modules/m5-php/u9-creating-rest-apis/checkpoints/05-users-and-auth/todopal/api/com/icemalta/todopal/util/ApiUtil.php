<?php
namespace com\icemalta\todopal\util;

class ApiUtil
{
    // PHP fills $_POST for POST requests only. For PATCH, a multipart/form-data body
    // (what Postman and FormData send) has to be split by hand. The fields are added to $a_data.
    public static function parse_raw_http_request(array &$a_data): void
    {
        // read incoming data
        $input = file_get_contents('php://input');

        // grab multipart boundary from content type header
        if (!preg_match('/boundary=(.*)$/', $_SERVER['CONTENT_TYPE'] ?? '', $matches)) {
            return;
        }
        $boundary = trim($matches[1], '"');

        // split content by boundary and get rid of last -- element
        $a_blocks = preg_split('/-+' . preg_quote($boundary, '/') . '/', $input);
        array_pop($a_blocks);

        // loop data blocks
        foreach ($a_blocks as $block) {
            if (empty($block)) {
                continue;
            }

            // parse uploaded files
            if (strpos($block, 'application/octet-stream') !== false) {
                // match "name", then everything after "stream" (optional) except for prepending newlines
                preg_match('/name=\"([^\"]*)\".*stream[\n|\r]+([^\n\r].*)?$/s', $block, $matches);
            }
            // parse all other fields
            else {
                // match "name" and optional value in between newline sequences
                preg_match('/name=\"([^\"]*)\"[\n|\r]+([^\n\r].*)?\r$/s', $block, $matches);
            }

            // A field with an empty value has no second match.
            if (isset($matches[1])) {
                $a_data[$matches[1]] = $matches[2] ?? '';
            }
        }
    }
}
