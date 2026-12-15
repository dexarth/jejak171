<?php

use App\Enums\AuditAction;
use App\Enums\Bangsa;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Voter;
use App\Models\VoterProfile;
use App\Models\Workspace;
use App\Support\IcNumber;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Profil Pengundi: IC search, the masked profile and the per-workspace overlay.

beforeEach(function () {
    $this->pejabat = Workspace::factory()->create(['key' => 'pejabat_yb', 'name' => 'Pejabat YB']);
    $this->parti = Workspace::factory()->create(['key' => 'parti', 'name' => 'Parti']);

    $this->officer = User::factory()->withTwoFactor()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create(['name' => 'Pegawai Contoh']);

    // 900101-00-1234: the "00" place-of-birth digits mean it can never be a real person's IC.
    $this->ic = '900101001234';
    $this->voter = Voter::factory()->create([
        'ic' => $this->ic,
        'name' => 'Pengundi Contoh A',
        'address' => 'No. 1, Jalan Contoh, Taman Contoh',
    ]);
});

function profileAudit(AuditAction $action)
{
    return AuditLog::withoutGlobalScopes()->where('action', $action);
}

function userWithRole(Workspace $workspace, WorkspaceRole $role): User
{
    return User::factory()->withTwoFactor()->inWorkspace($workspace, $role)->create();
}

// --- who may use it ----------------------------------------------------------

it('lets an Admin and an Officer search and open profiles', function (WorkspaceRole $role) {
    $this->actingAs(userWithRole($this->pejabat, $role));

    $this->get(route('voters.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('voters/index'));
    $this->get(route('voters.show', $this->voter))->assertOk();
})->with([WorkspaceRole::Admin, WorkspaceRole::Officer]);

it('forbids counter staff and viewers everywhere in Profil Pengundi', function (WorkspaceRole $role) {
    $this->actingAs(userWithRole($this->pejabat, $role));

    $this->get(route('voters.index'))->assertForbidden();
    $this->post(route('voters.search'), ['ic' => $this->ic])->assertForbidden();
    $this->get(route('voters.show', $this->voter))->assertForbidden();
    $this->patch(route('voters.profile.update', $this->voter), ['bangsa' => 'melayu'])->assertForbidden();

    expect(VoterProfile::withoutGlobalScopes()->count())->toBe(0);
})->with([WorkspaceRole::CounterStaff, WorkspaceRole::Viewer]);

it('sends a guest to the login page', function () {
    $this->get(route('voters.index'))->assertRedirect(route('login'));
    $this->get(route('voters.show', $this->voter))->assertRedirect(route('login'));
});

it('keeps an Officer without two-factor out until it is on', function () {
    $officer = User::factory()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create();

    $this->actingAs($officer)->get(route('voters.show', $this->voter))->assertRedirect();

    expect(profileAudit(AuditAction::ProfileViewed)->count())->toBe(0);
});

it('uses the role in the active workspace, not in another one', function () {
    $user = User::factory()->withTwoFactor()
        ->inWorkspace($this->pejabat, WorkspaceRole::Viewer)
        ->inWorkspace($this->parti, WorkspaceRole::Officer, active: false)
        ->create();

    $this->actingAs($user)->get(route('voters.show', $this->voter))->assertForbidden();

    $this->post(route('workspaces.switch', $this->parti));

    $this->get(route('voters.show', $this->voter))->assertOk();
});

// --- search ------------------------------------------------------------------

it('finds a voter by IC in any format and goes to a page that has no IC in its address', function (string $input) {
    $response = $this->actingAs($this->officer)->post(route('voters.search'), ['ic' => $input]);

    $response->assertRedirect(route('voters.show', $this->voter));
    expect($response->headers->get('Location'))->not->toContain('900101');
})->with(['no separators' => '900101001234', 'dashes' => '900101-00-1234', 'spaces' => '900101 00 1234']);

it('says so when the IC is not on the roll, without repeating the number', function () {
    $response = $this->actingAs($this->officer)->post(route('voters.search'), ['ic' => '900101-00-9999']);

    $response->assertSessionHasErrors(['ic' => 'Tiada rekod pengundi P.171 untuk nombor IC ini.']);
    expect(json_encode(session('errors')->getBag('default')->all()))->not->toContain('9999');
});

it('rejects input that is not a 12-digit IC', function (string $input) {
    $this->actingAs($this->officer)
        ->post(route('voters.search'), ['ic' => $input])
        ->assertSessionHasErrors(['ic' => 'Nombor IC mesti 12 digit.']);
})->with(['too short' => '90010100123', 'letters' => 'ABCDEFGHIJKL', 'too long' => '9001010012345']);

it('never leaves the IC in the session after a failed search', function () {
    $this->actingAs($this->officer)->post(route('voters.search'), ['ic' => '900101-00-9999']);

    expect(session()->get('_old_input', []))->not->toHaveKey('ic')
        ->and(json_encode(session()->all()))->not->toContain('9999');
});

it('never finds a voter by a hash or an encrypted value', function () {
    $this->actingAs($this->officer)
        ->post(route('voters.search'), ['ic' => $this->voter->ic_hash])
        ->assertSessionHasErrors('ic');
});

// --- the profile page -------------------------------------------------------

it('shows the roll details with a masked IC, a computed age and the DUN and PDM', function () {
    $this->actingAs($this->officer)
        ->get(route('voters.show', $this->voter))
        ->assertInertia(fn (Assert $page) => $page
            ->component('voters/show')
            ->where('voter.name', 'Pengundi Contoh A')
            ->where('voter.masked_ic', '******-**-1234')
            ->where('voter.age', IcNumber::from($this->ic)->age())
            ->where('voter.parlimen', 'P.171 Sepanggar')
            ->where('voter.dun.code', $this->voter->pollingDistrict->dun->code)
            ->where('voter.polling_district.code', $this->voter->pollingDistrict->code)
            ->where('voter.roll_address', 'No. 1, Jalan Contoh, Taman Contoh')
            ->where('profile.bangsa', 'tidak_dinyatakan')
            ->where('profile.verified_address', null)
            ->has('bangsa_options', count(Bangsa::cases()))
        );
});

it('never sends the full IC, its hash or its ciphertext to the browser', function () {
    $content = $this->actingAs($this->officer)->get(route('voters.show', $this->voter))->getContent();

    expect($content)->not->toContain($this->ic)
        ->and($content)->not->toContain('900101-00-1234')
        ->and($content)->not->toContain($this->voter->ic_hash)
        ->and($content)->not->toContain($this->voter->ic_encrypted);
});

it('records every profile view in the audit log', function () {
    $this->actingAs($this->officer)->get(route('voters.show', $this->voter));

    $log = profileAudit(AuditAction::ProfileViewed)->sole();

    expect($log->user_id)->toBe($this->officer->id)
        ->and($log->workspace_id)->toBe($this->pejabat->id)
        ->and($log->subject_id)->toBe($this->voter->id)
        ->and($log->subject_type)->toBe($this->voter->getMorphClass())
        ->and(json_encode($log->toArray()))->not->toContain($this->ic);
});

it('does not audit a view that was refused', function () {
    $this->actingAs(userWithRole($this->pejabat, WorkspaceRole::Viewer))->get(route('voters.show', $this->voter));

    expect(profileAudit(AuditAction::ProfileViewed)->count())->toBe(0);
});

it('answers 404 for a voter that does not exist', function () {
    $this->actingAs($this->officer)->get(route('voters.show', 999999))->assertNotFound();
});

// --- editing -----------------------------------------------------------------

it('saves the workspace profile, stamps who and when, and leaves the roll row alone', function () {
    $rollBefore = (array) DB::table('voters')->where('id', $this->voter->id)->first();

    $this->actingAs($this->officer)
        ->patch(route('voters.profile.update', $this->voter), [
            'verified_address' => 'Lot 5, Kampung Contoh',
            'remarks' => 'Catatan contoh',
            'bangsa' => 'kadazan_dusun',
        ])
        ->assertRedirect(route('voters.show', $this->voter));

    $profile = VoterProfile::sole();

    expect($profile->workspace_id)->toBe($this->pejabat->id)
        ->and($profile->verified_address)->toBe('Lot 5, Kampung Contoh')
        ->and($profile->remarks)->toBe('Catatan contoh')
        ->and($profile->bangsa)->toBe(Bangsa::KadazanDusun)
        ->and($profile->verified_by)->toBe($this->officer->id)
        ->and($profile->verified_at)->not->toBeNull()
        ->and((array) DB::table('voters')->where('id', $this->voter->id)->first())->toBe($rollBefore);
});

it('shows the workspace value where there is one and the roll value otherwise', function () {
    $this->actingAs($this->officer);

    $this->get(route('voters.show', $this->voter))
        ->assertInertia(fn (Assert $page) => $page->where('profile.verified_address', null)->where('voter.roll_address', 'No. 1, Jalan Contoh, Taman Contoh'));

    $this->patch(route('voters.profile.update', $this->voter), ['verified_address' => 'Lot 5, Kampung Contoh', 'bangsa' => 'tidak_dinyatakan']);

    $this->get(route('voters.show', $this->voter))
        ->assertInertia(fn (Assert $page) => $page
            ->where('profile.verified_address', 'Lot 5, Kampung Contoh')
            ->where('profile.verified_by', 'Pegawai Contoh')
            ->where('voter.roll_address', 'No. 1, Jalan Contoh, Taman Contoh')
        );
});

it('goes back to the roll address when the verified address is cleared', function () {
    $this->actingAs($this->officer);

    $this->patch(route('voters.profile.update', $this->voter), ['verified_address' => 'Lot 5', 'bangsa' => 'tidak_dinyatakan']);
    $this->patch(route('voters.profile.update', $this->voter), ['verified_address' => '', 'bangsa' => 'tidak_dinyatakan']);

    expect(VoterProfile::sole()->verified_address)->toBeNull();
});

it('audits an edit with the names of the fields that changed, never their values', function () {
    $this->actingAs($this->officer)->patch(route('voters.profile.update', $this->voter), [
        'verified_address' => 'Lot 5, Kampung Contoh',
        'remarks' => 'Catatan rahsia contoh',
        'bangsa' => 'tidak_dinyatakan',
    ]);

    $log = profileAudit(AuditAction::ProfileUpdated)->sole();

    expect($log->changes)->toBe(['fields' => ['verified_address', 'remarks']])
        ->and($log->user_id)->toBe($this->officer->id)
        ->and($log->workspace_id)->toBe($this->pejabat->id)
        ->and($log->subject_id)->toBe($this->voter->id)
        ->and(json_encode($log->toArray()))->not->toContain('Kampung Contoh')->not->toContain('rahsia');
});

it('writes nothing and audits nothing when nothing changed', function () {
    $this->actingAs($this->officer);

    $this->patch(route('voters.profile.update', $this->voter), ['verified_address' => null, 'remarks' => null, 'bangsa' => 'tidak_dinyatakan'])
        ->assertRedirect();

    expect(VoterProfile::count())->toBe(0)
        ->and(profileAudit(AuditAction::ProfileUpdated)->count())->toBe(0);

    $this->patch(route('voters.profile.update', $this->voter), ['remarks' => 'Satu', 'bangsa' => 'tidak_dinyatakan']);
    $this->patch(route('voters.profile.update', $this->voter), ['remarks' => 'Satu', 'bangsa' => 'tidak_dinyatakan']);

    expect(profileAudit(AuditAction::ProfileUpdated)->count())->toBe(1);
});

it('only audits the fields that actually changed on a later edit', function () {
    $this->actingAs($this->officer);

    $this->patch(route('voters.profile.update', $this->voter), ['remarks' => 'Satu', 'bangsa' => 'tidak_dinyatakan']);
    $this->patch(route('voters.profile.update', $this->voter), ['remarks' => 'Satu', 'bangsa' => 'bajau']);

    expect(profileAudit(AuditAction::ProfileUpdated)->latest('id')->first()->changes)->toBe(['fields' => ['bangsa']]);
});

it('defaults Bangsa to not stated and rejects anything outside the list', function () {
    expect(VoterProfile::factory()->create(['workspace_id' => $this->pejabat->id, 'voter_id' => $this->voter->id])->fresh()->bangsa)
        ->toBe(Bangsa::NotStated);

    $this->actingAs($this->officer)
        ->patch(route('voters.profile.update', $this->voter), ['bangsa' => 'tekaan-sendiri'])
        ->assertSessionHasErrors('bangsa');
});

it('validates the length of the address and remarks', function () {
    $this->actingAs($this->officer)
        ->patch(route('voters.profile.update', $this->voter), [
            'verified_address' => str_repeat('a', 501),
            'remarks' => str_repeat('a', 2001),
            'bangsa' => 'tidak_dinyatakan',
        ])
        ->assertSessionHasErrors(['verified_address', 'remarks']);
});

it('cannot be pointed at another workspace or another user through the request', function () {
    $this->actingAs($this->officer)->patch(route('voters.profile.update', $this->voter), [
        'remarks' => 'Satu',
        'bangsa' => 'tidak_dinyatakan',
        'workspace_id' => $this->parti->id,
        'verified_by' => 999,
    ]);

    $profile = VoterProfile::sole();

    expect($profile->workspace_id)->toBe($this->pejabat->id)
        ->and($profile->verified_by)->toBe($this->officer->id);
});

// --- isolation between workspaces -------------------------------------------

it('keeps one workspace profile of a voter invisible to the other', function () {
    VoterProfile::factory()->create([
        'workspace_id' => $this->parti->id,
        'voter_id' => $this->voter->id,
        'verified_address' => 'Alamat rahsia Parti',
        'remarks' => 'Catatan rahsia Parti',
        'bangsa' => Bangsa::Bajau,
    ]);

    $content = $this->actingAs($this->officer)->get(route('voters.show', $this->voter))
        ->assertInertia(fn (Assert $page) => $page
            ->where('profile.verified_address', null)
            ->where('profile.remarks', null)
            ->where('profile.bangsa', 'tidak_dinyatakan')
        )
        ->getContent();

    expect($content)->not->toContain('rahsia Parti');
});

it('lets each workspace keep its own profile of the same voter', function () {
    $partiOfficer = userWithRole($this->parti, WorkspaceRole::Officer);

    $this->actingAs($this->officer)->patch(route('voters.profile.update', $this->voter), ['remarks' => 'Pejabat', 'bangsa' => 'melayu']);
    $this->actingAs($partiOfficer)->patch(route('voters.profile.update', $this->voter), ['remarks' => 'Parti', 'bangsa' => 'cina']);

    $rows = VoterProfile::withoutGlobalScopes()->orderBy('workspace_id')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows->pluck('remarks')->all())->toBe(['Pejabat', 'Parti'])
        ->and($rows->pluck('bangsa')->all())->toBe([Bangsa::Malay, Bangsa::Chinese]);
});

it('does not let an edit in one workspace change the other workspace profile', function () {
    $partiProfile = VoterProfile::factory()->create([
        'workspace_id' => $this->parti->id,
        'voter_id' => $this->voter->id,
        'remarks' => 'Catatan Parti',
    ]);

    $this->actingAs($this->officer)->patch(route('voters.profile.update', $this->voter), ['remarks' => 'Catatan Pejabat', 'bangsa' => 'tidak_dinyatakan']);

    expect($partiProfile->fresh()->remarks)->toBe('Catatan Parti')
        ->and(VoterProfile::withoutGlobalScopes()->count())->toBe(2);
});

it('writes the audit rows of a view and an edit to the workspace the user was in', function () {
    $partiOfficer = userWithRole($this->parti, WorkspaceRole::Officer);

    $this->actingAs($partiOfficer);
    $this->get(route('voters.show', $this->voter));
    $this->patch(route('voters.profile.update', $this->voter), ['remarks' => 'Parti', 'bangsa' => 'tidak_dinyatakan']);

    expect(AuditLog::withoutGlobalScopes()->whereIn('action', [AuditAction::ProfileViewed, AuditAction::ProfileUpdated])->pluck('workspace_id')->unique()->all())
        ->toBe([$this->parti->id]);
});

it('shows a user only the profile rows of their active workspace', function () {
    $mine = VoterProfile::factory()->create(['workspace_id' => $this->pejabat->id]);
    $theirs = VoterProfile::factory()->create(['workspace_id' => $this->parti->id]);

    $this->actingAs($this->officer);

    expect(VoterProfile::pluck('id')->all())->toBe([$mine->id])
        ->and(VoterProfile::find($theirs->id))->toBeNull();
});

it('returns no profile rows for a guest, a deactivated account or a user with no workspace', function () {
    VoterProfile::factory()->create(['workspace_id' => $this->pejabat->id]);

    expect(VoterProfile::count())->toBe(0);

    $this->actingAs(User::factory()->deactivated()->inWorkspace($this->pejabat, WorkspaceRole::Officer)->create());
    expect(VoterProfile::count())->toBe(0);

    $this->actingAs(User::factory()->create());
    expect(VoterProfile::count())->toBe(0);
});

it('stamps a new profile with the active workspace', function () {
    $this->actingAs($this->officer);

    expect(VoterProfile::create(['voter_id' => $this->voter->id])->workspace_id)->toBe($this->pejabat->id);
});

it('allows only one profile per workspace and voter', function () {
    VoterProfile::factory()->create(['workspace_id' => $this->pejabat->id, 'voter_id' => $this->voter->id]);

    VoterProfile::factory()->create(['workspace_id' => $this->pejabat->id, 'voter_id' => $this->voter->id]);
})->throws(UniqueConstraintViolationException::class);
