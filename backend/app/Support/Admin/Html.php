<?php

namespace App\Support\Admin;

class Html
{
    /**
     * Minimal sanitiser for rich-text shown inside the admin (content may originate from the public site).
     * Removes active content while keeping formatting markup.
     */
    public static function clean(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|button|textarea|select|meta|link|base)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|button|textarea|select|meta|link|base)\b[^>]*/?>#is', '', $html);
        $html = preg_replace('#\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
        $html = preg_replace('#(href|src|action)\s*=\s*(["\']?)\s*(javascript|vbscript|data(?!:image/))\s*:#i', '$1=$2#blocked:', $html);

        return $html;
    }
}
