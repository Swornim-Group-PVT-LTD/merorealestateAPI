<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

class RealEstateRichText
{
    public function sanitize(string $value): string
    {
        if (! preg_match('/<\/?[a-z][^>]*>/i', $value)) {
            return $value;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', 'p,br,div,span,b,strong,i,em,u,s,ul,ol,li,a[href|title],blockquote,h2,h3,h4,hr,sub,sup');
        $config->set('URI.AllowedSchemes', ['https' => true, 'http' => true, 'mailto' => true, 'tel' => true]);

        return (new HTMLPurifier($config))->purify($value);
    }

    public function plainText(string $value): string
    {
        if (! preg_match('/<\/?[a-z][^>]*>/i', $value)) {
            return $value;
        }

        $withLineBreaks = preg_replace('~<br\s*/?>|</(?:div|p|li|h[2-4]|blockquote)>~i', "\n", $value);

        return trim(html_entity_decode(strip_tags($withLineBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
