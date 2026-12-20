<?php

namespace Domain\ListViews\Support;

use Illuminate\Validation\ValidationException;

final class ListViewConfigSchema
{
    public const VERSION = 1;

    public const MIN_WIDTH = 64;

    public const MAX_WIDTH = 960;

    public const MAX_COLUMNS = 50;

    public const MAX_FILTERS = 40;

    public const MAX_SEARCH_LENGTH = 255;

    public const MAX_PAYLOAD_BYTES = 32768;

    /** @var list<int> */
    public const ALLOWED_PER_PAGE = [10, 25, 50, 100];

    /**
     * @return array{
     *     version: int,
     *     columns: list<array{name: string, visible: bool, width: int|null, quickFilter: bool}>,
     *     quickFilterOrder: list<string>,
     *     filters: array<string, mixed>,
     *     sort: string|null,
     *     perPage: int,
     *     search?: string
     * }
     */
    public static function validate(string $entity, mixed $configuration): array
    {
        if (! is_array($configuration) || array_is_list($configuration)) {
            throw ValidationException::withMessages([
                'configuration' => 'The configuration must be an object.',
            ]);
        }

        $encoded = json_encode($configuration);
        if (! is_string($encoded) || strlen($encoded) > self::MAX_PAYLOAD_BYTES) {
            throw ValidationException::withMessages([
                'configuration' => 'The configuration payload is too large.',
            ]);
        }

        $errors = [];
        $version = $configuration['version'] ?? null;
        if ($version !== self::VERSION) {
            $errors['configuration.version'] = 'The configuration schema version is invalid.';
        }

        $columns = self::columns($configuration['columns'] ?? null, $errors);
        $quickFilterOrder = self::quickFilterOrder($configuration['quickFilterOrder'] ?? [], $columns, $errors);
        $filters = self::filters($entity, $configuration['filters'] ?? [], $errors);
        $sort = self::sort($configuration['sort'] ?? null, $errors);
        $perPage = self::perPage($configuration['perPage'] ?? null, $errors);
        $search = self::search($configuration['search'] ?? null, $errors);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $normalized = [
            'version' => self::VERSION,
            'columns' => $columns,
            'quickFilterOrder' => $quickFilterOrder,
            'filters' => $filters,
            'sort' => $sort,
            'perPage' => $perPage,
        ];

        if ($search !== null) {
            $normalized['search'] = $search;
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>  $errors
     * @return list<array{name: string, visible: bool, width: int|null, quickFilter: bool}>
     */
    private static function columns(mixed $columns, array &$errors): array
    {
        if (! is_array($columns) || ! array_is_list($columns) || $columns === []) {
            $errors['configuration.columns'] = 'The configuration must include at least one column.';

            return [];
        }

        if (count($columns) > self::MAX_COLUMNS) {
            $errors['configuration.columns'] = 'The configuration contains too many columns.';

            return [];
        }

        $normalized = [];
        $seen = [];
        $visibleCount = 0;

        foreach ($columns as $index => $column) {
            $prefix = 'configuration.columns.'.$index;
            if (! is_array($column) || array_is_list($column)) {
                $errors[$prefix] = 'Each column must be an object.';

                continue;
            }

            $unknown = array_diff(array_keys($column), ['name', 'visible', 'width', 'quickFilter']);
            if ($unknown !== []) {
                $errors[$prefix] = 'Column entries may only include name, visible, width, and quickFilter.';

                continue;
            }

            $name = $column['name'] ?? null;
            if (! is_string($name) || ! preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name) || strlen($name) > 64) {
                $errors[$prefix.'.name'] = 'The column identifier is invalid.';

                continue;
            }

            if (isset($seen[$name])) {
                $errors[$prefix.'.name'] = 'Column identifiers must be unique.';

                continue;
            }
            $seen[$name] = true;

            if (! array_key_exists('visible', $column) || ! is_bool($column['visible'])) {
                $errors[$prefix.'.visible'] = 'The column visibility must be a boolean.';

                continue;
            }

            $width = $column['width'] ?? null;
            if ($width !== null) {
                if (! is_int($width) && ! (is_float($width) && floor($width) === $width)) {
                    $errors[$prefix.'.width'] = 'The column width must be a pixel value or null.';

                    continue;
                }
                $width = (int) $width;
                if ($width < self::MIN_WIDTH || $width > self::MAX_WIDTH) {
                    $errors[$prefix.'.width'] = 'The column width must be between '.self::MIN_WIDTH.' and '.self::MAX_WIDTH.' pixels.';

                    continue;
                }
            }

            $quickFilter = $column['quickFilter'] ?? false;
            if (! is_bool($quickFilter)) {
                $errors[$prefix.'.quickFilter'] = 'The quick filter flag must be a boolean.';

                continue;
            }

            if ($column['visible'] === false) {
                $quickFilter = false;
            }

            if ($column['visible'] === true) {
                $visibleCount++;
            }

            $normalized[] = [
                'name' => $name,
                'visible' => $column['visible'],
                'width' => $width,
                'quickFilter' => $quickFilter,
            ];
        }

        if ($normalized !== [] && $visibleCount === 0) {
            $errors['configuration.columns'] = 'At least one column must remain visible.';
        }

        return $normalized;
    }

    /**
     * @param  list<array{name: string, visible: bool, width: int|null, quickFilter: bool}>  $columns
     * @param  array<string, string>  $errors
     * @return list<string>
     */
    private static function quickFilterOrder(mixed $order, array $columns, array &$errors): array
    {
        if ($order === null) {
            $order = [];
        }

        if (! is_array($order) || ! array_is_list($order)) {
            $errors['configuration.quickFilterOrder'] = 'The quick filter order must be a list of column identifiers.';

            return [];
        }

        $allowed = [];
        foreach ($columns as $column) {
            if ($column['quickFilter']) {
                $allowed[$column['name']] = true;
            }
        }

        $normalized = [];
        $seen = [];
        foreach ($order as $index => $name) {
            if (! is_string($name) || ! isset($allowed[$name])) {
                $errors['configuration.quickFilterOrder.'.$index] = 'The quick filter order contains an invalid column.';

                continue;
            }
            if (isset($seen[$name])) {
                $errors['configuration.quickFilterOrder.'.$index] = 'Quick filter identifiers must be unique.';

                continue;
            }
            $seen[$name] = true;
            $normalized[] = $name;
        }

        foreach (array_keys($allowed) as $name) {
            if (! isset($seen[$name])) {
                $normalized[] = $name;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>  $errors
     * @return array<string, mixed>
     */
    private static function filters(string $entity, mixed $filters, array &$errors): array
    {
        if ($filters === null) {
            return [];
        }

        if (! is_array($filters) || (array_is_list($filters) && $filters !== [])) {
            $errors['configuration.filters'] = 'The filters must be an object.';

            return [];
        }

        if (count($filters) > self::MAX_FILTERS) {
            $errors['configuration.filters'] = 'The configuration contains too many filters.';

            return [];
        }

        $normalized = [];
        foreach ($filters as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $key)) {
                $errors['configuration.filters'] = 'A filter key is invalid.';

                continue;
            }

            if (! ListViewEntityCatalog::allowsFilterKey($entity, $key)) {
                $errors['configuration.filters.'.$key] = 'The filter is not supported for this entity.';

                continue;
            }

            if (! self::isFilterValue($value)) {
                $errors['configuration.filters.'.$key] = 'The filter value is invalid.';

                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>  $errors
     */
    private static function sort(mixed $sort, array &$errors): ?string
    {
        if ($sort === null || $sort === '') {
            return null;
        }

        if (! is_string($sort) || ! preg_match('/^-?[A-Za-z][A-Za-z0-9_]*$/', $sort) || strlen($sort) > 65) {
            $errors['configuration.sort'] = 'The sort value is invalid.';

            return null;
        }

        return $sort;
    }

    /**
     * @param  array<string, string>  $errors
     */
    private static function perPage(mixed $perPage, array &$errors): int
    {
        if (! is_int($perPage) && ! (is_numeric($perPage) && (int) $perPage == $perPage)) {
            $errors['configuration.perPage'] = 'The page size is invalid.';

            return 10;
        }

        $perPage = (int) $perPage;
        if (! in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $errors['configuration.perPage'] = 'The page size must be 10, 25, 50, or 100.';

            return 10;
        }

        return $perPage;
    }

    /**
     * @param  array<string, string>  $errors
     */
    private static function search(mixed $search, array &$errors): ?string
    {
        if ($search === null) {
            return null;
        }

        if (! is_string($search) || strlen($search) > self::MAX_SEARCH_LENGTH) {
            $errors['configuration.search'] = 'The search value is invalid.';

            return null;
        }

        return $search;
    }

    private static function isFilterValue(mixed $value): bool
    {
        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return true;
        }

        if (is_string($value)) {
            return strlen($value) <= 255;
        }

        if (! is_array($value) || ! array_is_list($value) || count($value) > 50) {
            return false;
        }

        foreach ($value as $item) {
            if ($item !== null && ! is_bool($item) && ! is_int($item) && ! is_float($item) && ! (is_string($item) && strlen($item) <= 255)) {
                return false;
            }
        }

        return true;
    }
}
