<?php

namespace Database\Seeders;

use App\Models\PlanProduct;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Radio104FMPlansSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('vehicles') || ! Schema::hasTable('plan_products')) {
            return;
        }

        $filterCols = fn (string $table, array $row): array => array_intersect_key(
            $row,
            array_flip(Schema::getColumnListing($table))
        );

        $vehicle = Vehicle::where('name', 'like', '%104%')
            ->orWhere('sigla', 'like', '%104%')
            ->first();

        if (! $vehicle) {
            $vehicle = Vehicle::create($filterCols('vehicles', [
                'name' => 'Rádio 104 FM',
                'sigla' => '104 FM',
                'slug' => 'radio-104-fm',
                'media_type' => 'radio',
                'group_name' => 'Rede Pampa',
                'pptx_bg_color' => '#5B117A',
                'pptx_accent_color' => '#EC1E79',
                'pptx_text_color' => '#FFFFFF',
                'pptx_dark_theme' => true,
                'institutional_headline' => 'A rádio jovem e conectada da Grande Porto Alegre',
                'institutional_text' => 'Programação musical, entretenimento e forte proximidade com o público por meio de ações promocionais e ativações presenciais.',
                'audience_summary' => 'Audiência qualificada na Grande Porto Alegre com forte engajamento no rádio e nas redes sociais.',
                'website_url' => 'https://www.104fm.com.br',
                'is_active' => true,
            ]));
        }

        $plans = [
            [
                'name' => 'Patrocínio Manhã — Rádio 104 FM',
                'category' => 'patrocinio',
                'determination' => 'Manhã 104',
                'frequency_schedule' => 'Segunda a sexta • Manhã',
                'hosts_cast' => 'Equipe / Locução Rádio 104 FM',
                'editorial_synopsis' => 'Assinatura de marca na faixa da manhã da Rádio 104 FM, conectando o anunciante aos picos de audiência diária.',
                'pricing_mode' => 'monthly',
                'base_table_price' => 15000.00,
                'sort_order' => 10,
                'items' => [
                    ['title' => 'Vinhetas de abertura e encerramento do programa', 'specifications' => 'Gravadas • Faixa da manhã', 'quantity' => 40, 'default_quantity' => 40, 'unit_label' => 'inserções/mês', 'unit_value' => 0],
                    ['title' => 'Comerciais de 30" na programação', 'specifications' => 'Segunda a sábado', 'quantity' => 90, 'default_quantity' => 90, 'unit_label' => 'inserções/mês', 'unit_value' => 0],
                    ['title' => 'Citações / boletins ao vivo', 'specifications' => 'Durante a faixa patrocinada', 'quantity' => 20, 'default_quantity' => 20, 'unit_label' => 'citações/mês', 'unit_value' => 0],
                ],
                'modifiers' => [
                    ['label' => 'Pacote Trimestral', 'modifier_type' => 'percent_discount', 'value' => 10, 'is_default' => false],
                ],
            ],
            [
                'name' => 'Blitz Rádio 104 FM',
                'category' => 'blitz',
                'determination' => 'Blitz Promocional 104',
                'frequency_schedule' => 'Sextas ou sábados • 1h no local',
                'hosts_cast' => 'Equipe de Promoção & Redes 104 FM',
                'editorial_synopsis' => 'Ativação presencial com equipe e cobertura digital para gerar fluxo, experimentação e presença de marca no ponto de venda ou evento.',
                'pricing_mode' => 'per_action',
                'base_table_price' => 6500.00,
                'sort_order' => 20,
                'items' => [
                    ['title' => 'Ação presencial no local (duração de 1h)', 'specifications' => 'Equipe promocional e brindes', 'quantity' => 1, 'default_quantity' => 1, 'unit_label' => 'ação', 'unit_value' => 0],
                    ['title' => 'Chamadas de expectativa gravadas de 15"', 'specifications' => 'Veiculadas antes da ação', 'quantity' => 6, 'default_quantity' => 6, 'unit_label' => 'chamadas', 'unit_value' => 0],
                    ['title' => 'Intervenção ao vivo no ar de 60"', 'specifications' => 'Durante a ação', 'quantity' => 1, 'default_quantity' => 1, 'unit_label' => 'entrada', 'unit_value' => 0],
                    ['title' => 'Cobertura em Stories / Reels (Instagram e Facebook)', 'specifications' => 'Registro da ação', 'quantity' => 3, 'default_quantity' => 3, 'unit_label' => 'conteúdos', 'unit_value' => 0],
                ],
                'modifiers' => [
                    ['label' => 'Pacote 12 Blitz', 'modifier_type' => 'percent_discount', 'value' => 15, 'is_default' => false],
                ],
            ],
            [
                'name' => 'Mídia Avulsa — Rádio 104 FM',
                'category' => 'avulsa',
                'determination' => 'Spots / Chamadas Avulsas',
                'frequency_schedule' => 'Programação diária • Sob demanda',
                'hosts_cast' => 'Programação Rádio 104 FM',
                'editorial_synopsis' => 'Plano flexível de inserções avulsas para campanhas pontuais, ofertas relâmpago ou reforço de frequência.',
                'pricing_mode' => 'package',
                'base_table_price' => 4500.00,
                'sort_order' => 30,
                'items' => [
                    ['title' => 'Comerciais de 30" na programação', 'specifications' => 'Rotativo diário', 'quantity' => 60, 'default_quantity' => 60, 'unit_label' => 'inserções', 'unit_value' => 0],
                    ['title' => 'Chamadas / testemunhais curtos', 'specifications' => 'Conforme roteiro', 'quantity' => 15, 'default_quantity' => 15, 'unit_label' => 'inserções', 'unit_value' => 0],
                ],
                'modifiers' => [
                    ['label' => 'Desconto Volume', 'modifier_type' => 'percent_discount', 'value' => 5, 'is_default' => false],
                ],
            ],
        ];

        foreach ($plans as $planData) {
            $items = $planData['items'];
            $modifiers = $planData['modifiers'];
            unset($planData['items'], $planData['modifiers']);

            $product = PlanProduct::where('vehicle_id', $vehicle->id)
                ->where('name', $planData['name'])
                ->first();

            if (! $product) {
                $row = array_merge($planData, [
                    'vehicle_id' => $vehicle->id,
                    'slug' => Str::slug($planData['name'] . '-' . Str::random(4)),
                    'is_active' => true,
                    'include_vehicle_institutional' => true,
                ]);
                $product = PlanProduct::create($filterCols('plan_products', $row));
            }

            if (Schema::hasTable('plan_product_items') && $product->items()->count() === 0) {
                foreach ($items as $idx => $it) {
                    $product->items()->create($filterCols('plan_product_items', array_merge($it, [
                        'vehicle_id' => $vehicle->id,
                        'channel' => 'radio',
                        'is_default_selected' => true,
                        'sort_order' => $idx + 1,
                    ])));
                }
            }

            if (Schema::hasTable('plan_product_modifiers') && $product->modifiers()->count() === 0) {
                foreach ($modifiers as $idx => $mod) {
                    $product->modifiers()->create($filterCols('plan_product_modifiers', array_merge($mod, [
                        'sort_order' => $idx + 1,
                    ])));
                }
            }
        }
    }
}