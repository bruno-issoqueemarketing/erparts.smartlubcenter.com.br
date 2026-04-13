<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NomenclaturaSeeder extends Seeder
{
    public function run(): void
    {
        $nomenclaturas = [
            // ── Óleos e Lubrificantes ─────────────────────────────────────────
            ['codigo' => '2710.19.31', 'descricao' => 'Óleos de base lubrificante para motores', 'unidade' => 'L', 'categoria' => 'Óleos e Lubrificantes'],
            ['codigo' => '2710.19.32', 'descricao' => 'Óleos lubrificantes para motores de combustão interna', 'unidade' => 'L', 'categoria' => 'Óleos e Lubrificantes'],
            ['codigo' => '2710.19.33', 'descricao' => 'Óleos lubrificantes para transmissões automáticas', 'unidade' => 'L', 'categoria' => 'Óleos e Lubrificantes'],
            ['codigo' => '2710.19.34', 'descricao' => 'Óleos para engrenagens e diferencial', 'unidade' => 'L', 'categoria' => 'Óleos e Lubrificantes'],
            ['codigo' => '2710.19.35', 'descricao' => 'Óleos para uso hidráulico em veículos automotores', 'unidade' => 'L', 'categoria' => 'Óleos e Lubrificantes'],
            ['codigo' => '2710.19.39', 'descricao' => 'Outros óleos lubrificantes de uso automotivo', 'unidade' => 'L', 'categoria' => 'Óleos e Lubrificantes'],
            ['codigo' => '3403.19.90', 'descricao' => 'Preparações lubrificantes e aditivos para óleos', 'unidade' => 'L', 'categoria' => 'Óleos e Lubrificantes'],
            ['codigo' => '3403.99.90', 'descricao' => 'Graxas lubrificantes para uso automotivo', 'unidade' => 'KG', 'categoria' => 'Óleos e Lubrificantes'],

            // ── Arrefecimento e Fluidos ───────────────────────────────────────
            ['codigo' => '3820.00.00', 'descricao' => 'Preparações anticongelantes e fluidos de arrefecimento', 'unidade' => 'L', 'categoria' => 'Arrefecimento e Fluidos'],
            ['codigo' => '2905.31.00', 'descricao' => 'Etilenoglicol (monoetilenoglicol) — base fluido radiador', 'unidade' => 'L', 'categoria' => 'Arrefecimento e Fluidos'],
            ['codigo' => '3819.00.00', 'descricao' => 'Fluido de freio e líquidos para transmissões hidráulicas', 'unidade' => 'L', 'categoria' => 'Arrefecimento e Fluidos'],
            ['codigo' => '2711.19.90', 'descricao' => 'Fluido de arla 32 (ureia automotiva) para emissões diesel', 'unidade' => 'L', 'categoria' => 'Arrefecimento e Fluidos'],

            // ── Filtros ───────────────────────────────────────────────────────
            ['codigo' => '8421.23.00', 'descricao' => 'Filtros de óleo para motores de combustão interna', 'unidade' => 'UN', 'categoria' => 'Filtros'],
            ['codigo' => '8421.31.00', 'descricao' => 'Filtros de ar para motores de combustão interna', 'unidade' => 'UN', 'categoria' => 'Filtros'],
            ['codigo' => '8421.39.20', 'descricao' => 'Filtros de combustível (gasolina/diesel/flex)', 'unidade' => 'UN', 'categoria' => 'Filtros'],
            ['codigo' => '8421.39.30', 'descricao' => 'Filtros de habitáculo / cabine (ar-condicionado)', 'unidade' => 'UN', 'categoria' => 'Filtros'],
            ['codigo' => '8421.99.90', 'descricao' => 'Outros filtros para uso automotivo', 'unidade' => 'UN', 'categoria' => 'Filtros'],

            // ── Motor e Partes ────────────────────────────────────────────────
            ['codigo' => '8409.91.10', 'descricao' => 'Virabrequins para motores a gasolina ou flex', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.91.20', 'descricao' => 'Bielas para motores a gasolina ou flex', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.91.30', 'descricao' => 'Pistões (êmbolos) para motores a gasolina ou flex', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.91.40', 'descricao' => 'Anéis de pistão (segmentos) para motores a gasolina', 'unidade' => 'JG', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.91.50', 'descricao' => 'Válvulas de admissão e escapamento para motores', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.91.60', 'descricao' => 'Cabeçotes para motores a gasolina ou flex', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.91.90', 'descricao' => 'Outras partes para motores a gasolina ou flex', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.99.10', 'descricao' => 'Virabrequins para motores diesel', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.99.20', 'descricao' => 'Pistões para motores diesel', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.99.30', 'descricao' => 'Anéis de pistão para motores diesel', 'unidade' => 'JG', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8409.99.90', 'descricao' => 'Outras partes para motores diesel', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8484.10.00', 'descricao' => 'Juntas e vedações metálicas (jogo de retífica de motor)', 'unidade' => 'JG', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8484.20.00', 'descricao' => 'Retentores e vedações de eixo para uso automotivo', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],
            ['codigo' => '8484.90.00', 'descricao' => 'Outras juntas e partes para motores', 'unidade' => 'UN', 'categoria' => 'Motor e Partes'],

            // ── Arrefecimento (Radiadores e Bombas) ───────────────────────────
            ['codigo' => '8708.91.10', 'descricao' => 'Radiadores para automóveis de passageiros', 'unidade' => 'UN', 'categoria' => 'Arrefecimento'],
            ['codigo' => '8708.91.90', 'descricao' => 'Outros radiadores para veículos automotores', 'unidade' => 'UN', 'categoria' => 'Arrefecimento'],
            ['codigo' => '8413.30.90', 'descricao' => 'Bombas de água para veículos automotores', 'unidade' => 'UN', 'categoria' => 'Arrefecimento'],
            ['codigo' => '8413.50.90', 'descricao' => 'Bombas de combustível para veículos', 'unidade' => 'UN', 'categoria' => 'Arrefecimento'],

            // ── Freios ────────────────────────────────────────────────────────
            ['codigo' => '8708.30.11', 'descricao' => 'Freios e servo-freios para automóveis de passageiros', 'unidade' => 'UN', 'categoria' => 'Freios'],
            ['codigo' => '8708.30.19', 'descricao' => 'Freios e servo-freios para outros veículos', 'unidade' => 'UN', 'categoria' => 'Freios'],
            ['codigo' => '8708.30.90', 'descricao' => 'Partes de freios — cilindros, pinças, discos, tambores', 'unidade' => 'UN', 'categoria' => 'Freios'],
            ['codigo' => '6813.81.00', 'descricao' => 'Pastilhas de freio sem amianto para veículos', 'unidade' => 'JG', 'categoria' => 'Freios'],
            ['codigo' => '6813.89.00', 'descricao' => 'Lonas de freio e materiais de fricção sem amianto', 'unidade' => 'JG', 'categoria' => 'Freios'],

            // ── Suspensão e Direção ───────────────────────────────────────────
            ['codigo' => '8708.80.10', 'descricao' => 'Amortecedores de suspensão para automóveis de passeio', 'unidade' => 'UN', 'categoria' => 'Suspensão e Direção'],
            ['codigo' => '8708.80.90', 'descricao' => 'Outros amortecedores para veículos', 'unidade' => 'UN', 'categoria' => 'Suspensão e Direção'],
            ['codigo' => '7320.20.00', 'descricao' => 'Molas helicoidais de aço para suspensão de veículos', 'unidade' => 'UN', 'categoria' => 'Suspensão e Direção'],
            ['codigo' => '7320.10.00', 'descricao' => 'Molas de lâmina e folhas de mola para veículos', 'unidade' => 'KG', 'categoria' => 'Suspensão e Direção'],
            ['codigo' => '8708.94.90', 'descricao' => 'Volantes, colunas e caixas de direção para veículos', 'unidade' => 'UN', 'categoria' => 'Suspensão e Direção'],
            ['codigo' => '8708.99.50', 'descricao' => 'Buchas, bandejas, pivôs e articulações de suspensão', 'unidade' => 'UN', 'categoria' => 'Suspensão e Direção'],
            ['codigo' => '8708.50.90', 'descricao' => 'Terminais de direção, barras e componentes de direção', 'unidade' => 'UN', 'categoria' => 'Suspensão e Direção'],

            // ── Transmissão ───────────────────────────────────────────────────
            ['codigo' => '8708.40.10', 'descricao' => 'Caixas de câmbio para automóveis de passageiros', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '8708.40.90', 'descricao' => 'Caixas de câmbio para outros veículos', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '8708.93.10', 'descricao' => 'Embreagens e suas partes para automóveis de passeio', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '8708.93.90', 'descricao' => 'Embreagens e partes para outros veículos', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '8708.50.10', 'descricao' => 'Semieixos e eixos transmissores com juntas homocinéticas', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '8708.60.00', 'descricao' => 'Eixos traseiros não motores e partes para veículos', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '8482.10.10', 'descricao' => 'Rolamentos de esferas para uso automotivo', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '8482.20.00', 'descricao' => 'Rolamentos de roletes cônicos para veículos', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '4010.31.00', 'descricao' => 'Correias de distribuição (dentadas) para motores', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '4010.32.00', 'descricao' => 'Correias poly-V para acessórios do motor', 'unidade' => 'UN', 'categoria' => 'Transmissão'],
            ['codigo' => '4010.39.00', 'descricao' => 'Outras correias de transmissão de borracha', 'unidade' => 'UN', 'categoria' => 'Transmissão'],

            // ── Sistema Elétrico ──────────────────────────────────────────────
            ['codigo' => '8507.10.00', 'descricao' => 'Baterias de chumbo para veículos automotores', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8511.10.00', 'descricao' => 'Velas de ignição para motores a gasolina', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8511.20.00', 'descricao' => 'Magnetos, dínamos-magneto e volantes magnéticos', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8511.30.00', 'descricao' => 'Distribuidores e bobinas de ignição', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8511.40.00', 'descricao' => 'Motores de arranque (partida) para veículos', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8511.50.00', 'descricao' => 'Alternadores e dínamos para veículos automotores', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8511.80.20', 'descricao' => 'Módulos de ignição e centelha eletrônica', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8544.30.00', 'descricao' => 'Jogos de cabos de velas de ignição', 'unidade' => 'JG', 'categoria' => 'Elétrico'],
            ['codigo' => '8512.20.10', 'descricao' => 'Faróis e lanternas para veículos automotores', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8512.30.00', 'descricao' => 'Buzinas e avisadores sonoros para veículos', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8512.40.00', 'descricao' => 'Limpadores de para-brisa para veículos', 'unidade' => 'UN', 'categoria' => 'Elétrico'],
            ['codigo' => '8536.50.90', 'descricao' => 'Interruptores, relés e fusíveis para uso automotivo', 'unidade' => 'UN', 'categoria' => 'Elétrico'],

            // ── Injeção Eletrônica e Sensores ─────────────────────────────────
            ['codigo' => '8481.80.92', 'descricao' => 'Bicos injetores de combustível (válvulas injetoras)', 'unidade' => 'UN', 'categoria' => 'Injeção e Sensores'],
            ['codigo' => '8481.20.10', 'descricao' => 'Válvulas solenoides para sistemas de injeção', 'unidade' => 'UN', 'categoria' => 'Injeção e Sensores'],
            ['codigo' => '8481.80.99', 'descricao' => 'Outros valvulamentos para veículos — EGR, borboleta', 'unidade' => 'UN', 'categoria' => 'Injeção e Sensores'],
            ['codigo' => '9026.20.19', 'descricao' => 'Sensores de pressão e temperatura para veículos', 'unidade' => 'UN', 'categoria' => 'Injeção e Sensores'],
            ['codigo' => '9025.19.90', 'descricao' => 'Sensores de temperatura (NTC, PTC) para motor', 'unidade' => 'UN', 'categoria' => 'Injeção e Sensores'],
            ['codigo' => '8543.70.99', 'descricao' => 'Sensores de rotação, posição e oxigênio (sonda lambda)', 'unidade' => 'UN', 'categoria' => 'Injeção e Sensores'],
            ['codigo' => '8708.99.90', 'descricao' => 'Módulos e unidades de controle eletrônico (ECU/ECM)', 'unidade' => 'UN', 'categoria' => 'Injeção e Sensores'],

            // ── Escapamento ───────────────────────────────────────────────────
            ['codigo' => '8708.92.10', 'descricao' => 'Silenciadores e tubos de escapamento para automóveis', 'unidade' => 'UN', 'categoria' => 'Escapamento'],
            ['codigo' => '8708.92.90', 'descricao' => 'Outros silenciadores e escapamentos para veículos', 'unidade' => 'UN', 'categoria' => 'Escapamento'],
            ['codigo' => '8421.39.20', 'descricao' => 'Catalisadores / conversores catalíticos de escapamento', 'unidade' => 'UN', 'categoria' => 'Escapamento'],

            // ── Pneus, Câmaras e Rodas ────────────────────────────────────────
            ['codigo' => '4011.10.00', 'descricao' => 'Pneus novos para automóveis de passageiros', 'unidade' => 'UN', 'categoria' => 'Pneus e Rodas'],
            ['codigo' => '4011.20.10', 'descricao' => 'Pneus novos para veículos de carga leve', 'unidade' => 'UN', 'categoria' => 'Pneus e Rodas'],
            ['codigo' => '4011.20.90', 'descricao' => 'Pneus novos para ônibus e caminhões', 'unidade' => 'UN', 'categoria' => 'Pneus e Rodas'],
            ['codigo' => '4011.40.00', 'descricao' => 'Pneus para motocicletas e ciclomotores', 'unidade' => 'UN', 'categoria' => 'Pneus e Rodas'],
            ['codigo' => '4013.10.00', 'descricao' => 'Câmaras de ar para automóveis e motocicletas', 'unidade' => 'UN', 'categoria' => 'Pneus e Rodas'],
            ['codigo' => '8708.70.10', 'descricao' => 'Rodas e aros de alumínio para automóveis de passeio', 'unidade' => 'UN', 'categoria' => 'Pneus e Rodas'],
            ['codigo' => '8708.70.90', 'descricao' => 'Outras rodas e partes para veículos', 'unidade' => 'UN', 'categoria' => 'Pneus e Rodas'],

            // ── Vidros e Carroceria ───────────────────────────────────────────
            ['codigo' => '7007.11.00', 'descricao' => 'Vidros temperados para veículos (lunes, janelas)', 'unidade' => 'UN', 'categoria' => 'Carroceria e Vidros'],
            ['codigo' => '7007.21.00', 'descricao' => 'Para-brisas de vidro laminado para veículos', 'unidade' => 'UN', 'categoria' => 'Carroceria e Vidros'],
            ['codigo' => '8708.29.90', 'descricao' => 'Para-choques e partes de carroceria para veículos', 'unidade' => 'UN', 'categoria' => 'Carroceria e Vidros'],
            ['codigo' => '8708.10.00', 'descricao' => 'Para-choques completos para veículos automotores', 'unidade' => 'UN', 'categoria' => 'Carroceria e Vidros'],
            ['codigo' => '8708.21.00', 'descricao' => 'Cintos de segurança para veículos automotores', 'unidade' => 'UN', 'categoria' => 'Carroceria e Vidros'],
            ['codigo' => '8708.29.10', 'descricao' => 'Airbags e sistemas de segurança passiva para veículos', 'unidade' => 'UN', 'categoria' => 'Carroceria e Vidros'],

            // ── Borrachas e Mangueiras ────────────────────────────────────────
            ['codigo' => '4009.12.00', 'descricao' => 'Mangueiras de borracha para arrefecimento com conexões', 'unidade' => 'UN', 'categoria' => 'Borrachas e Vedações'],
            ['codigo' => '4009.22.00', 'descricao' => 'Mangueiras reforçadas com acessórios metálicos', 'unidade' => 'UN', 'categoria' => 'Borrachas e Vedações'],
            ['codigo' => '4016.93.00', 'descricao' => 'Juntas, gaxetas e vedações de borracha para veículos', 'unidade' => 'UN', 'categoria' => 'Borrachas e Vedações'],
            ['codigo' => '4016.99.90', 'descricao' => 'Outros artigos de borracha vulcanizada para veículos', 'unidade' => 'UN', 'categoria' => 'Borrachas e Vedações'],

            // ── Motocicletas e Partes ─────────────────────────────────────────
            ['codigo' => '8714.10.00', 'descricao' => 'Partes e acessórios para motocicletas', 'unidade' => 'UN', 'categoria' => 'Motocicletas'],
            ['codigo' => '8714.99.90', 'descricao' => 'Outros acessórios para motocicletas e ciclomotores', 'unidade' => 'UN', 'categoria' => 'Motocicletas'],

            // ── Acessórios e Utilitários ──────────────────────────────────────
            ['codigo' => '8708.99.10', 'descricao' => 'Partes e acessórios para veículos — uso geral', 'unidade' => 'UN', 'categoria' => 'Acessórios'],
            ['codigo' => '8302.30.00', 'descricao' => 'Ferragens e acessórios para portas de veículos', 'unidade' => 'UN', 'categoria' => 'Acessórios'],
            ['codigo' => '3214.10.00', 'descricao' => 'Mastique e massa para carroceria de veículos', 'unidade' => 'KG', 'categoria' => 'Acessórios'],
            ['codigo' => '3208.10.00', 'descricao' => 'Tintas e vernizes automotivos base poliéster', 'unidade' => 'L', 'categoria' => 'Acessórios'],
            ['codigo' => '3926.30.00', 'descricao' => 'Acessórios e guarnições de plástico para veículos', 'unidade' => 'UN', 'categoria' => 'Acessórios'],
        ];

        $agora = now();

        foreach ($nomenclaturas as &$row) {
            $row['ativo']      = true;
            $row['created_at'] = $agora;
            $row['updated_at'] = $agora;
        }
        unset($row);

        // Insere ignorando duplicatas (safe para re-run)
        foreach ($nomenclaturas as $row) {
            DB::table('nomenclatura')->updateOrInsert(
                ['codigo' => $row['codigo']],
                $row
            );
        }
    }
}
