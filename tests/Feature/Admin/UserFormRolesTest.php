<?php

use Spatie\Permission\Models\Role;

/** The staff form lists roles by their translated name; a role the owner created keeps its own name. */
it('shows translated role names on the staff form', function () {
    Role::findOrCreate('مشرف الفرع', 'web');

    $this->actingAs(staffUser('admin'))
        ->get(route('admin.users.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('roles', fn ($roles) => collect($roles)->contains(['name' => 'order-manager', 'label' => 'مدير الطلبات'])
                && collect($roles)->contains(['name' => 'sales-rep', 'label' => 'مندوب مبيعات'])
                && collect($roles)->contains(['name' => 'مشرف الفرع', 'label' => 'مشرف الفرع'])
                && collect($roles)->doesntContain('name', 'super-admin')));
});
