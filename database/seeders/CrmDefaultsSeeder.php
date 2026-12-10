<?php

namespace Database\Seeders;

use App\Models\CrmContactType;
use App\Models\CrmJustification;
use App\Models\CrmSegment;
use App\Models\CrmSituation;
use Illuminate\Database\Seeder;

class CrmDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $contactTypes = [
            'Visita',
            'Ligação',
            'Mensagem (WhatsApp, SMS, E-Mail, Redes Sociais, Outro)',
        ];
        foreach ($contactTypes as $i => $name) {
            CrmContactType::firstOrCreate(
                ['name' => $name],
                ['sort_order' => ($i + 1) * 10, 'is_active' => true]
            );
        }

        $segments = [
            'Academias',
            'Acessórios / Bijouterias',
            'Advogados',
            'Agências de Publicidade',
            'Agências de Turismo',
            'Agropecuárias',
            'Assistências Técnicas',
            'Associações de classe',
            'Atacado e Varejo',
            'Automotivo/Oficinas Mecânicas',
            'Bailão/Bandas/CTG',
            'Bancos/Financeiras',
            'Bares/Botecos/Casas noturnas',
            'Bazar',
            'Bebidas/Água',
            'Casa de Festas',
            'Clínicas em geral',
            'Confeitarias/Padarias',
            'Conselho/Sindicatos',
            'Consórcios',
            'Construtoras/Empreendimentos',
            'Cooperativas',
            'Cosméticos/Protetor Solar',
            'Educação',
            'Elétricas e Eletrônicas',
            'Empresa de Vigilância',
            'Estabelecimentos de ensino',
            'Estéticas/Cabelereiros',
            'Farmácias',
            'Festas/Eventos',
            'Financeiro / Previdência Privada / Seguros',
            'Floriculturas',
            'Fotografia',
            'Funerárias/Cemitérios',
            'Games/Informática',
            'Geriatrias',
            'Governo',
            'Hospital',
            'Hotéis',
            'Igreja',
            'Imobiliário',
            'Indústria',
            'Indústria de Alimentos',
            'Laboratório',
            'Lavanderias',
            'Livrarias/Papelarias',
            'Máquinas Agrícolas',
            'Materiais de Construção/Ferragem',
            'Medicamentos',
            'Mercados e Açougues',
            'Motel/Sauna',
            'Móveis/Decoração',
            'Óticas/Joalherias',
            'Outros',
            'Panelas/Louças/Talheres',
            'Perfume/Aromatizantes/Difusores',
            'Pet/Clínica Veterinária/Alimento Animal',
            'Pizzarias e Restaurantes',
            'Produtoras',
            'Profissionais liberais',
            'Revendas de veículos',
            'Serviços',
            'Shopping',
            'Supermercado/Hipermercado',
            'Suplementos',
            'Telefonia/telecomunicações',
            'Transportadoras',
            'Transportes',
            'Varejo',
            'Vestuário/calçados',
            'Vinho/Vinícola',
        ];
        foreach ($segments as $i => $name) {
            CrmSegment::firstOrCreate(
                ['name' => $name],
                ['sort_order' => ($i + 1) * 10, 'is_active' => true]
            );
        }

        $situations = [
            ['name' => 'Não tem interesse', 'color' => 'danger', 'requires_followup' => false, 'is_closed_deal' => false],
            ['name' => 'Acompanhamento Pós venda', 'color' => 'info', 'requires_followup' => false, 'is_closed_deal' => false],
            ['name' => 'Retornar Contato em data futura', 'color' => 'warning', 'requires_followup' => true, 'is_closed_deal' => false],
            ['name' => 'Negócio fechado', 'color' => 'success', 'requires_followup' => false, 'is_closed_deal' => true],
            ['name' => 'Sem Dados Adicionais', 'color' => 'gray', 'requires_followup' => false, 'is_closed_deal' => false],
            ['name' => 'Expediente Interno', 'color' => 'gray', 'requires_followup' => false, 'is_closed_deal' => false],
            ['name' => 'Contato Retorno', 'color' => 'info', 'requires_followup' => false, 'is_closed_deal' => false],
            ['name' => 'Reunião agendada', 'color' => 'primary', 'requires_followup' => true, 'is_closed_deal' => false],
            ['name' => 'Em análise com cliente/agência', 'color' => 'warning', 'requires_followup' => false, 'is_closed_deal' => false],
            ['name' => 'Cadastro Negado', 'color' => 'danger', 'requires_followup' => false, 'is_closed_deal' => false],
            ['name' => 'Mídia Cancelada/Remanejada', 'color' => 'danger', 'requires_followup' => false, 'is_closed_deal' => false],
            ['name' => 'Prospecção', 'color' => 'info', 'requires_followup' => false, 'is_closed_deal' => false],
        ];
        foreach ($situations as $i => $row) {
            CrmSituation::firstOrCreate(
                ['name' => $row['name']],
                [
                    'color' => $row['color'],
                    'requires_followup' => $row['requires_followup'],
                    'is_closed_deal' => $row['is_closed_deal'],
                    'sort_order' => ($i + 1) * 10,
                    'is_active' => true,
                ]
            );
        }

        $justifications = [
            'Visita externa desde o início do expediente',
            'Reunião externa / Evento',
            'Trabalho externo / Home Office',
            'Atraso justificado',
            'Saída antecipada autorizada',
            'Atestado / Consulta médica',
            'Folga / Compensação de horas',
            'Outro motivo',
        ];
        foreach ($justifications as $i => $name) {
            CrmJustification::firstOrCreate(
                ['name' => $name],
                ['sort_order' => ($i + 1) * 10, 'is_active' => true]
            );
        }
    }
}