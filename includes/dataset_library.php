<?php
declare(strict_types=1);

/** Build the Food Library only from labeled folders and images that exist locally. */
function foodguard_dataset_catalog(): array
{
    $root = dirname(__DIR__) . '/ml_service/datasets/raw/AgriFreshNET/Processed Data';
    if (!is_dir($root)) return [];
    $catalog = [];
    foreach (new DirectoryIterator($root) as $folder) {
        if ($folder->isDot() || !$folder->isDir()) continue;
        $name = $folder->getFilename();
        if (preg_match('/^semi[\s_]+fresh\s+(.+)$/iu', $name, $m)) { $class = 'Near Expiry'; $foodName = $m[1]; }
        elseif (preg_match('/^fresh\s+(.+)$/iu', $name, $m)) { $class = 'Fresh'; $foodName = $m[1]; }
        elseif (preg_match('/^rotten\s+(.+)$/iu', $name, $m)) { $class = 'Spoiled'; $foodName = $m[1]; }
        else continue;
        $foodName = preg_replace('/\s*\([^)]*\)\s*$/u', '', trim($foodName)) ?? trim($foodName);
        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $foodName));
        if ($slug === '') continue;
        $catalog[$slug] ??= ['slug'=>$slug,'name'=>mb_convert_case($foodName, MB_CASE_TITLE, 'UTF-8'),'classes'=>[],'images'=>[]];
        $catalog[$slug]['classes'][$class] = true;
        $images = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder->getPathname(), FilesystemIterator::SKIP_DOTS));
        foreach ($images as $image) {
            if ($image->isFile() && in_array(strtolower($image->getExtension()), ['jpg','jpeg','png','webp'], true)) {
                $catalog[$slug]['images'][$class] = $image->getPathname();
                break;
            }
        }
    }
    foreach ($catalog as &$food) {
        $food['classes'] = array_values(array_filter(['Fresh','Near Expiry','Spoiled'], static fn(string $class): bool => isset($food['classes'][$class])));
    }
    unset($food);
    uasort($catalog, static fn(array $a,array $b): int => strcasecmp($a['name'],$b['name']));
    return array_values($catalog);
}

function foodguard_dataset_image(string $slug, string $freshness): ?string
{
    if (!preg_match('/^[a-z0-9]+$/D', $slug) || !in_array($freshness, ['Fresh','Near Expiry','Spoiled'], true)) return null;
    foreach (foodguard_dataset_catalog() as $food) if ($food['slug'] === $slug) return $food['images'][$freshness] ?? null;
    return null;
}
