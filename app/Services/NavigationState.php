<?php

namespace App\Services;

use Illuminate\Http\Request;

class NavigationState
{
    public function selected(array $modules, Request $request): ?string
    {
        $best = null;
        $bestScore = -1;
        foreach ($modules as $module) {
            foreach ($module['items'] as $item) {
                if (empty($item['route']) || (($item['adminOnly'] ?? false) && $request->user()?->role !== 'admin')) {
                    continue;
                }
                $matches = $request->routeIs($item['route']) || (! empty($item['patterns']) && $request->routeIs(...$item['patterns']));
                if (! $matches) {
                    continue;
                }
                $parameters = $item['parameters'] ?? [];
                foreach ($parameters as $key => $value) {
                    if ((string) $request->query($key, '') !== (string) $value) {
                        continue 2;
                    }
                }
                $score = count($parameters) * 100 + ($request->routeIs($item['route']) ? 10 : 1);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $module['label'].'::'.$item['label'];
                }
            }
        }

        return $best;
    }

    public function matches(Request $request, string $route, array $parameters = []): bool
    {
        if (! $request->routeIs($route)) {
            return false;
        }
        foreach ($parameters as $key => $value) {
            if ((string) $request->query($key, '') !== (string) $value) {
                return false;
            }
        }

        return true;
    }
}
