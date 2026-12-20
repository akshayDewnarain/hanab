export interface ListViewSettingsInterface {
    employees_can_create_listviews: boolean;
    employees_can_edit_listviews: boolean;
    employees_can_delete_listviews: boolean;
    employees_can_duplicate_listviews: boolean;
    employees_can_customize_columns: boolean;
    employees_can_resize_columns: boolean;
    employees_can_set_default_listview: boolean;
    employees_max_personal_listviews_per_entity: number | null;
    can_manage_global: boolean;
}
