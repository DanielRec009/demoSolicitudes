<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Services\ProcesadorSolicitudes;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(ProcesadorSolicitudes $procesador): void
    {
        $areas = [
            ['Donaciones', 'donaciones', 'Karla Méndez', 'emerald', 'Donativos en dinero o especie, donantes recurrentes y comprobantes.'],
            ['Voluntariado', 'voluntariado', 'José Martínez', 'sky', 'Personas que quieren ser voluntarias o hacer horas sociales.'],
            ['Programas Sociales', 'programas-sociales', 'Ana Hernández', 'violet', 'Beneficiarios: becas, apoyo a familias, inscripción a programas.'],
            ['Alianzas', 'alianzas', 'Ricardo López', 'amber', 'Empresas, instituciones y convenios de responsabilidad social.'],
            ['Atención General', 'atencion-general', 'Equipo de Atención', 'slate', 'Consultas generales, agradecimientos, quejas y temas sin área clara.'],
        ];

        foreach ($areas as [$nombre, $slug, $responsable, $color, $descripcion]) {
            Area::updateOrCreate(['slug' => $slug], compact('nombre', 'responsable', 'color', 'descripcion'));
        }

        $ejemplos = [
            [
                'nombre' => 'María José Rivas',
                'email' => 'mariajose.rivas@example.com',
                'asunto' => 'Quiero apoyar',
                'mensaje' => "Buenas tardes, conocí su trabajo en redes sociales y quisiera hacer una donación mensual de \$50. ¿Me pueden indicar cómo hacer la transferencia? También mi hija de 17 años quiere hacer sus horas sociales con ustedes, ¿tienen cupos para enero? Mi número es 7012-3456.",
            ],
            [
                'nombre' => 'Carlos Alfaro',
                'email' => 'calfaro@example.com',
                'asunto' => 'Beca escolar',
                'mensaje' => "Hola, soy padre de 3 niños en Soyapango. Me dijeron que tienen un programa de becas escolares. Perdí mi trabajo el mes pasado y necesito apoyo urgente con los útiles y uniformes antes de que inicie el año escolar. ¿Qué documentos necesito?",
            ],
            [
                'nombre' => 'Lic. Patricia Gómez',
                'email' => 'pgomez@example.com',
                'asunto' => 'Propuesta de alianza RSE',
                'mensaje' => "Estimados, escribo de parte de Distribuidora del Pacífico S.A. de C.V. Nuestro departamento de responsabilidad social empresarial busca una organización para un convenio de voluntariado corporativo durante 2027. Nos gustaría agendar una reunión. Teléfono de oficina 2250-8800.",
            ],
            [
                'nombre' => 'Roberto Castillo',
                'email' => 'rcastillo@example.com',
                'asunto' => 'Comprobante pendiente',
                'mensaje' => "Hice una donación de \$300 hace tres semanas y todavía no he recibido el comprobante para mi declaración de renta. Ya escribí dos veces y nadie me responde. Estoy bastante molesto, necesito el documento esta semana.",
            ],
            [
                'nombre' => 'Andrea Flores',
                'email' => 'andrea.flores@example.com',
                'asunto' => 'Gracias',
                'mensaje' => "Solo quería felicitarlos por la jornada de salud del sábado en Santa Tecla. Mi mamá fue atendida y quedó muy contenta. Gracias por todo lo que hacen.",
            ],
            [
                'nombre' => 'Kevin Portillo',
                'email' => 'kevin.portillo@example.com',
                'asunto' => null,
                'mensaje' => "Hola, estudio ingeniería y tengo tiempo libre los fines de semana. Me gustaría ser voluntario, sé de computación y diseño. ¿Cómo me inscribo?",
            ],
        ];

        foreach ($ejemplos as $i => $ejemplo) {
            $solicitud = $procesador->procesar($ejemplo + ['canal' => $i % 2 ? 'correo' : 'formulario']);
            $solicitud->forceFill(['created_at' => now()->subHours(($i + 1) * 5)])->save();
        }

        // Algunas ya atendidas, para que el panel se vea vivo.
        \App\Models\Solicitud::whereHas('contacto', fn ($q) => $q->where('email', 'andrea.flores@example.com'))
            ->update(['estado' => 'respondida', 'respondida_at' => now()->subHour()]);
        \App\Models\Solicitud::whereHas('contacto', fn ($q) => $q->where('email', 'pgomez@example.com'))
            ->update(['estado' => 'en_proceso']);
    }
}
