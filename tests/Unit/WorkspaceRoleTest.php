<?php

use App\Enums\WorkspaceRole;

it('labels every role in Bahasa Melayu', function () {
    expect(WorkspaceRole::Admin->label())->toBe('Pentadbir')
        ->and(WorkspaceRole::Officer->label())->toBe('Pegawai')
        ->and(WorkspaceRole::CounterStaff->label())->toBe('Petugas Kaunter')
        ->and(WorkspaceRole::Viewer->label())->toBe('Pemerhati');
});

it('has a label for every case', function () {
    foreach (WorkspaceRole::cases() as $role) {
        expect($role->label())->toBeString()->not->toBeEmpty();
    }
});
