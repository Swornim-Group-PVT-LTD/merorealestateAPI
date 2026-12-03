<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class NormalizeLegacyInput
{
    public function handle(Request $request, Closure $next)
    {
        foreach ([$request->query, $request->isJson() ? $request->json() : $request->request, $request->files] as $bag) {
            $bag->replace($this->normalize($bag->all()));
        }

        return $next($request);
    }

    private function normalize(array $values): array
    {
        $normalized = [];

        foreach ($values as $key => $value) {
            $key = strtolower((string) $key);
            // PHP converts dots in multipart field names to underscores.
            $key = match ($key) {
                'productfiles_imgfile' => 'productfiles.imgfile',
                'applicationformfile_imgfile' => 'applicationformfile.imgfile',
                default => $key,
            };
            if (preg_match('/^(caruoseldetailsvm|images)\[(\d+)\][._](\w+)$/', $key, $match)) {
                $key = "{$match[1]}.{$match[2]}.{$match[3]}";
            }

            if (in_array($key, ['status', 'deleted', 'isactive', 'approved', 'can_view_all_data', 'can_view_all_department'], true)
                && is_string($value)) {
                $value = match (strtolower($value)) {
                    'true' => true,
                    'false' => false,
                    default => $value,
                };
            }

            data_set($normalized, $key, is_array($value) ? $this->normalize($value) : $value);
        }

        return $normalized;
    }
}
