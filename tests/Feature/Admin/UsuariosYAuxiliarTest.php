<?php

namespace Tests\Feature\Admin;

use App\Models\Modalidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuariosYAuxiliarTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_admin_crea_una_auxiliar_administrativa(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.docentes.store'), [
            'name' => 'María Auxiliar', 'email' => 'maria@example.test',
            'password' => 'secreta123', 'password_confirmation' => 'secreta123', 'rol' => 'auxiliar',
        ])->assertSessionHas('success');

        $this->assertSame('auxiliar', User::where('email', 'maria@example.test')->value('rol'));
    }

    public function test_la_auxiliar_entra_a_matricular_y_matriculas_pero_no_a_lo_demas(): void
    {
        $aux = User::factory()->auxiliar()->create();

        $this->actingAs($aux)->get('/dashboard')->assertRedirect(route('admin.prematriculas.index'));
        $this->actingAs($aux)->get(route('admin.prematriculas.index'))->assertOk()
            ->assertSee('Matricular')->assertSee('Auxiliar administrativa')->assertDontSee('Configuración');
        $this->actingAs($aux)->get(route('prematricula.index'))->assertOk();

        foreach (['admin.dashboard', 'admin.configuracion.index', 'admin.periodos.index', 'admin.modalidades.index', 'admin.docentes.index'] as $ruta) {
            $this->actingAs($aux)->get(route($ruta))->assertForbidden();
        }
    }

    public function test_el_docente_no_entra_a_la_lista_de_matriculas(): void
    {
        $docente = User::factory()->docente()->create();
        $this->actingAs($docente)->get(route('admin.prematriculas.index'))->assertForbidden();
    }

    public function test_la_auxiliar_puede_matricular_en_cualquier_modalidad(): void
    {
        $aux = User::factory()->auxiliar()->create();
        $this->assertTrue($aux->gestionaMatriculas());
        $this->assertFalse($aux->esAdmin());
        Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        \App\Models\Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula', 'activo' => true,
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(),
        ]);
        // Sin modalidades asignadas igual las ve todas (como el admin).
        $this->actingAs($aux)->get(route('prematricula.create'))->assertOk()
            ->assertDontSee('No tenés ninguna modalidad asignada')->assertSee('Diurna');
    }

    public function test_el_admin_edita_datos_tipo_y_contrasena(): void
    {
        $admin = User::factory()->admin()->create();
        $docente = User::factory()->docente()->create(['email' => 'viejo@example.test']);

        $this->actingAs($admin)->get(route('admin.docentes.edit', $docente))->assertOk();

        $this->actingAs($admin)->put(route('admin.docentes.update', $docente), [
            'name' => 'Nombre Nuevo', 'email' => 'nuevo@example.test', 'rol' => 'auxiliar',
            'password' => 'otraclave1', 'password_confirmation' => 'otraclave1', 'acceso_becas' => '1',
        ])->assertRedirect(route('admin.docentes.index'))->assertSessionHas('success');

        $docente->refresh();
        $this->assertSame('Nombre Nuevo', $docente->name);
        $this->assertSame('nuevo@example.test', $docente->email);
        $this->assertSame('auxiliar', $docente->rol);
        $this->assertTrue($docente->acceso_becas);
        $this->assertTrue(Hash::check('otraclave1', $docente->password));
    }

    public function test_sin_contrasena_no_la_cambia(): void
    {
        $admin = User::factory()->admin()->create();
        $docente = User::factory()->docente()->create(['password' => 'original123']);

        $this->actingAs($admin)->put(route('admin.docentes.update', $docente), [
            'name' => $docente->name, 'email' => $docente->email, 'rol' => 'admin',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('original123', $docente->fresh()->password));
        $this->assertSame('admin', $docente->fresh()->rol);
    }

    public function test_no_se_puede_dar_superadmin_ni_cambiar_el_propio_tipo(): void
    {
        $admin = User::factory()->admin()->create();
        $docente = User::factory()->docente()->create();

        $this->actingAs($admin)->put(route('admin.docentes.update', $docente), [
            'name' => 'X', 'email' => $docente->email, 'rol' => 'superadmin',
        ])->assertSessionHasErrors('rol');
        $this->assertSame('docente', $docente->fresh()->rol);

        $this->actingAs($admin)->put(route('admin.docentes.update', $admin), [
            'name' => 'Yo', 'email' => $admin->email, 'rol' => 'docente',
        ])->assertSessionHasNoErrors();
        $this->assertSame('admin', $admin->fresh()->rol);
        $this->assertSame('Yo', $admin->fresh()->name);
    }

    public function test_un_admin_no_modifica_al_superadmin(): void
    {
        $admin = User::factory()->admin()->create();
        $super = User::factory()->superAdmin()->create(['name' => 'Super']);

        $this->actingAs($admin)->put(route('admin.docentes.update', $super), [
            'name' => 'Hackeado', 'email' => $super->email,
        ])->assertSessionHas('error');
        $this->assertSame('Super', $super->fresh()->name);
    }

    public function test_el_correo_no_puede_repetirse(): void
    {
        $admin = User::factory()->admin()->create();
        $a = User::factory()->docente()->create();
        $b = User::factory()->docente()->create(['email' => 'ocupado@example.test']);

        $this->actingAs($admin)->put(route('admin.docentes.update', $a), [
            'name' => 'A', 'email' => 'ocupado@example.test', 'rol' => 'docente',
        ])->assertSessionHasErrors('email');
    }

    public function test_crear_docente_exige_modalidad_y_luego_puede_matricular(): void
    {
        $admin = User::factory()->admin()->create();
        $diurna = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        \App\Models\Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula', 'activo' => true,
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(),
        ]);
        $datos = [
            'name' => 'Profe Nuevo', 'email' => 'profe@example.test',
            'password' => 'secreta123', 'password_confirmation' => 'secreta123', 'rol' => 'docente',
        ];

        $this->actingAs($admin)->post(route('admin.docentes.store'), $datos)->assertSessionHasErrors('modalidades');
        $this->assertDatabaseMissing('users', ['email' => 'profe@example.test']);

        $this->actingAs($admin)->post(route('admin.docentes.store'), $datos + ['modalidades' => [$diurna->id]])
            ->assertSessionHasNoErrors();
        $profe = User::where('email', 'profe@example.test')->first();
        $this->assertSame([$diurna->id], $profe->modalidades->pluck('id')->all());

        $this->actingAs($profe)->get(route('prematricula.create'))->assertOk()
            ->assertDontSee('No tenés ninguna modalidad asignada');
    }

    public function test_editar_docente_asigna_modalidades(): void
    {
        $admin = User::factory()->admin()->create();
        $diurna = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        $nocturna = Modalidad::create(['nombre' => 'Nocturna', 'activa' => true]);
        $docente = User::factory()->docente()->create();

        $this->actingAs($admin)->get(route('admin.docentes.index'))->assertSee('Sin modalidad');

        $this->actingAs($admin)->put(route('admin.docentes.update', $docente), [
            'name' => $docente->name, 'email' => $docente->email, 'rol' => 'docente',
            'modalidades' => [$diurna->id, $nocturna->id],
        ])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing([$diurna->id, $nocturna->id], $docente->modalidades()->pluck('modalidades.id')->all());
    }
}
