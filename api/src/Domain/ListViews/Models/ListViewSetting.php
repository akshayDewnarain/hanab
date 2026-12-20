<?php

namespace Domain\ListViews\Models;

use Illuminate\Database\Eloquent\Model;

class ListViewSetting extends Model
{
    protected $table = 'list_view_settings';

    /** @var list<string> */
    protected $fillable = [
        'employees_can_create_listviews',
        'employees_can_edit_listviews',
        'employees_can_delete_listviews',
        'employees_can_duplicate_listviews',
        'employees_can_customize_columns',
        'employees_can_resize_columns',
        'employees_can_set_default_listview',
        'employees_max_personal_listviews_per_entity',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'employees_can_create_listviews' => 'boolean',
            'employees_can_edit_listviews' => 'boolean',
            'employees_can_delete_listviews' => 'boolean',
            'employees_can_duplicate_listviews' => 'boolean',
            'employees_can_customize_columns' => 'boolean',
            'employees_can_resize_columns' => 'boolean',
            'employees_can_set_default_listview' => 'boolean',
            'employees_max_personal_listviews_per_entity' => 'integer',
        ];
    }

    public static function current(): self
    {
        $settings = static::query()->first();
        if ($settings instanceof self) {
            return $settings;
        }

        $settings = new self;
        $settings->fill([
            'employees_can_create_listviews' => true,
            'employees_can_edit_listviews' => true,
            'employees_can_delete_listviews' => true,
            'employees_can_duplicate_listviews' => true,
            'employees_can_customize_columns' => true,
            'employees_can_resize_columns' => true,
            'employees_can_set_default_listview' => true,
            'employees_max_personal_listviews_per_entity' => null,
        ]);
        $settings->save();

        return $settings->refresh();
    }

    /**
     * @return array<string, bool|int|null>
     */
    public function toSettingsArray(): array
    {
        return [
            'employees_can_create_listviews' => $this->employees_can_create_listviews,
            'employees_can_edit_listviews' => $this->employees_can_edit_listviews,
            'employees_can_delete_listviews' => $this->employees_can_delete_listviews,
            'employees_can_duplicate_listviews' => $this->employees_can_duplicate_listviews,
            'employees_can_customize_columns' => $this->employees_can_customize_columns,
            'employees_can_resize_columns' => $this->employees_can_resize_columns,
            'employees_can_set_default_listview' => $this->employees_can_set_default_listview,
            'employees_max_personal_listviews_per_entity' => $this->employees_max_personal_listviews_per_entity,
        ];
    }
}
