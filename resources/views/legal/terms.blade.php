@extends('legal.layout', ['title' => 'Termos de Uso'])

@section('content')
    <h1>Termos de Uso</h1>
    <p class="meta"><strong>Última atualização:</strong> 27 de setembro de 2026 · <strong>Contato jurídico:</strong> <a href="mailto:contato@ai.ther.social">contato@ai.ther.social</a>.</p>

    <p>Estes Termos de Uso ("Termos") regulam o acesso e o uso da plataforma ai.ther ("ai.ther", "nós" ou "plataforma"), disponibilizada em <a href="{{ config('app.url') }}">{{ config('app.url') }}</a>. Ao criar uma conta, iniciar um teste, contratar um plano ou utilizar qualquer funcionalidade, você ("usuário") declara que leu, entendeu e concorda integralmente com estes Termos e com a <a href="{{ route('legal.privacy') }}">Política de Privacidade</a>. Se você não concorda, não utilize o serviço.</p>

    <h2>1. Descrição do serviço</h2>
    <p>O ai.ther é um software como serviço para planejar, criar, agendar, publicar e acompanhar conteúdo em redes sociais conectadas pelo próprio usuário, além de oferecer recursos de assistência por inteligência artificial, automações, colaboração em workspaces e integração por MCP. Recursos de API pública podem ser disponibilizados conforme o roadmap e a disponibilidade do produto.</p>
    <p>O ai.ther é um serviço em evolução. Funcionalidades podem ser adicionadas, alteradas, limitadas ou descontinuadas, observado o disposto na cláusula 19.</p>

    <h2>2. Elegibilidade e conta</h2>
    <p>Você deve ter capacidade legal para contratar e, se estiver aceitando estes Termos por uma pessoa jurídica, declarar que possui poderes para vinculá-la. É proibido criar conta em nome de terceiros sem autorização.</p>
    <p>Você se compromete a fornecer informações verídicas, completas e atualizadas, a manter a confidencialidade de suas credenciais e a responder por toda atividade realizada em sua conta e nos workspaces aos quais tiver acesso. Notifique-nos imediatamente sobre qualquer uso não autorizado.</p>

    <h2>3. Uso aceitável</h2>
    <p>Ao usar o ai.ther, você concorda em não:</p>
    <ul>
        <li>publicar, armazenar ou disseminar conteúdo ilícito, ilegal, difamatório, fraudulento, enganoso, discriminatório, violento, sexualmente explícito envolvendo menores, ou que viole direitos de terceiros, incluindo direitos autorais, marcas, imagem, honra e privacidade;</li>
        <li>praticar spam, publicidade massificada não consentida, manipulação de engajamento, uso de bots para inflar métricas ou qualquer conduta que viole as regras das redes sociais conectadas;</li>
        <li>violar leis, regulamentos, sigilo profissional ou obrigações contratuais aplicáveis;</li>
        <li>tentar obter acesso não autorizado, contornar limites técnicos, realizar testes de intrusão sem autorização escrita, ou sobrecarregar a infraestrutura;</li>
        <li>realizar engenharia reversa, descompilar ou desmontar o serviço, no que não for expressamente permitido pela legislação aplicável, observado que componentes distribuídos sob a GNU AGPL-3.0 permanecem sujeitos aos direitos concedidos por essa licença;</li>
        <li>revender, sublicenciar ou explorar o serviço como se fosse produto próprio, salvo autorização expressa;</li>
        <li>inserir código malicioso, realizar scraping abusivo ou usar o serviço para treinar modelos de forma não autorizada.</li>
    </ul>
    <p>A violação desta cláusula autoriza a suspensão ou o encerramento do acesso, conforme a cláusula 18.</p>

    <h2>4. Conteúdo do usuário e licença de operação</h2>
    <p>Você mantém a titularidade de todo conteúdo, marca, mídia, texto e dado que enviar à plataforma ("Conteúdo do Usuário"). Você é o único responsável por garantir que possui todos os direitos, licenças e permissões necessários para o Conteúdo do Usuário, inclusive para contas, páginas e perfis conectados.</p>
    <p>Para operar o serviço, você nos concede uma licença limitada, não exclusiva, mundial e pelo prazo necessário para armazenar, processar, reproduzir, transmitir e publicar o Conteúdo do Usuário exclusivamente para executar as ações que você solicitar, incluindo o envio às redes sociais conectadas e o funcionamento dos recursos de inteligência artificial e automação. Essa licença se encerra quando o conteúdo é excluído ou a conta é encerrada, ressalvadas cópias em backups e obrigações legais de retenção.</p>
    <p>Você declara que o Conteúdo do Usuário não viola estes Termos nem direitos de terceiros e nos isenta de responsabilidade por reivindicações relacionadas, conforme a cláusula 17.</p>

    <h2>5. Integrações e plataformas de terceiros</h2>
    <p>O ai.ther permite conectar contas de redes sociais e outros serviços de terceiros, como Instagram, Facebook, LinkedIn, X/Twitter, TikTok, YouTube, Pinterest, Threads, Telegram, Mastodon e Discord. Cada integração é regida também pelos termos, políticas e limites da respectiva plataforma.</p>
    <p>Não controlamos as APIs de terceiros e não garantimos disponibilidade contínua, compatibilidade, aprovação de revisão, alcance, entregabilidade, monetização ou preservação de recursos. Uma plataforma pode alterar, limitar, cobrar ou descontinuar sua API a qualquer momento, podendo interromper publicações, métricas ou conexões sem nossa intervenção. O ai.ther não responde por bloqueios, suspensões ou restrições aplicados por terceiros à sua conta.</p>

    <section class="highlight" aria-labelledby="creditos-x">
        <span class="tag">Atenção · créditos de publicação</span>
        <h2 id="creditos-x">6. Política de créditos do X/Twitter</h2>
        <p>O X é a <strong>única rede social com custo comercial de publicação</strong> no ai.ther. As demais redes suportadas não consomem créditos de publicação.</p>
        <ul>
            <li><strong>1 crédito</strong> por publicação enviada ao X <strong>sem link</strong>.</li>
            <li><strong>15 créditos</strong> por publicação enviada ao X <strong>com link</strong>.</li>
            <li>Os créditos de publicação renovam a cada ciclo mensal de cobrança e <strong>não acumulam</strong> para o ciclo seguinte.</li>
            <li>Quando o recurso de "defuse" de links está ativo, as URLs da versão do X são reescritas para uma forma <strong>não clicável</strong> antes do envio. A medida evita a tarifa maior de post com link, mas <strong>pode reduzir a entregabilidade e o alcance</strong> da publicação.</li>
            <li>Sem o "defuse" ativo, a publicação com link consome 15 créditos; com o "defuse" ativo, a publicação passa a ser tratada como sem link para fins de consumo, ainda que o texto permaneça com o endereço não clicável.</li>
            <li>O conteúdo publicado e o consumo de créditos decorrente são de responsabilidade do usuário. Consumo de créditos não gera reembolso, salvo exigência legal.</li>
        </ul>
        <p>Você é responsável por acompanhar o saldo e planejar as publicações dentro dos limites do seu plano.</p>
    </section>

    <h2>7. Créditos de IA e limites de uso</h2>
    <p>Cada plano inclui limites mensais de conteúdo, créditos de inteligência artificial e créditos de publicação. Os créditos de IA são debitados conforme o uso dos recursos de IA (por exemplo, por tokens de texto ou por imagem ou vídeo gerado) e os limites de uso são verificados no momento da ação.</p>
    <p>Os limites renovam a cada ciclo mensal e não acumulam. Ao esgotar um limite, a funcionalidade correspondente pode ficar indisponível até a renovação ou a contratação de um plano superior. Não há reembolso por créditos não utilizados.</p>

    <h2>8. Recursos de inteligência artificial</h2>
    <p>Os recursos de IA podem produzir resultados incompletos, imprecisos ou incorretos. As saídas são sugestões e não constituem aconselhamento jurídico, médico, financeiro ou profissional. Você é responsável por revisar, editar e aprovar todo conteúdo antes de publicar, bem como por não inserir dados pessoais, sensíveis ou confidenciais além do necessário e autorizado.</p>
    <p>Ao utilizar um recurso de IA, você solicita o envio do comando e dos dados necessários à tarefa a provedores externos de IA. Isso pode incluir seu conteúdo, informações de marca, texto de sites analisados e instruções de imagem. Os provedores e as condições de uso dos dados podem variar; cotas gratuitas de alguns provedores permitem o uso de entradas e saídas para melhoria de produtos e revisão humana. Consulte a <a href="{{ route('legal.privacy') }}">Política de Privacidade</a> para entender esse compartilhamento e evite inserir informações de terceiros sem a devida autorização.</p>

    <h2>9. Automações</h2>
    <p>As automações executam tarefas conforme a configuração do usuário e podem depender de terceiros. Você é responsável por configurar, testar e monitorar suas automações e por garantir que elas não violem estes Termos nem as regras das redes sociais. Automações mal configuradas podem gerar publicações indevidas, cujo conteúdo permanece sob sua responsabilidade.</p>

    <h2>10. MCP e API</h2>
    <p>O acesso via MCP e, quando disponível, via API pública destina-se a usuários autorizados. Você é responsável por proteger chaves e credenciais, por limitar o acesso de terceiros e por todo uso realizado por meio delas. Podemos aplicar limites de requisições, restringir escopos e descontinuar versões para proteger a plataforma e os demais usuários.</p>

    <h2>11. Assinaturas, teste e cobrança</h2>
    <p>Os planos são oferecidos por assinatura mensal com os valores e limites exibidos na página de preços e no momento do checkout. Os pagamentos são processados pelo Stripe, que trata os dados de pagamento conforme suas próprias políticas.</p>
    <p>O teste gratuito tem duração de 7 dias e <strong>exige cartão de crédito</strong> no ato do cadastro. O acesso é liberado após a conclusão do Stripe Checkout. Ao fim do período de teste, a assinatura é convertida automaticamente na cobrança recorrente do plano escolhido, salvo cancelamento antes do término do teste.</p>
    <p>As assinaturas são renovadas automaticamente por período mensal até o cancelamento. Você pode cancelar a qualquer momento pelos controles da conta; o cancelamento interrompe a renovação, mas o acesso permanece disponível até o fim do período já pago. Não há reembolso proporcional (<em>pro rata</em>) por períodos não utilizados, salvo quando a lei exigir.</p>
    <p>Você autoriza a cobrança recorrente no meio de pagamento informado e se responsabiliza por manter os dados atualizados. Falhas de pagamento podem levar à suspensão do acesso. O ai.ther não armazena diretamente os dados completos do cartão.</p>

    <h2>12. Oferta Founder de lançamento</h2>
    <p>A oferta Founder é uma promoção de lançamento limitada a um número de vagas, com preços promocionais exibidos na página de preços e no checkout, como as condições de lançamento para os planos Anjo e Querubim.</p>
    <ul>
        <li>É limitada a <strong>uma oferta por conta</strong>, sendo pessoal e não transferível.</li>
        <li>O preço promocional é mantido <strong>enquanto a assinatura permanecer ativa e sem interrupção</strong>.</li>
        <li>Cancelamento, inadimplência ou interrupção da assinatura implicam perda definitiva da condição Founder, <strong>sem reabertura de vaga</strong> e sem direito a nova promoção.</li>
        <li>As vagas são finitas e podem se esgotar a qualquer momento. Ao iniciar o checkout a vaga é reservada temporariamente e passa a definitiva quando a assinatura é criada; reservas não concluídas podem ser liberadas para outros clientes.</li>
    </ul>
    <p>A oferta não se converte em direito adquirido sobre preços futuros dos planos regulares e pode ser encerrada a critério do ai.ther para novas contratações, respeitadas as assinaturas Founder já ativas.</p>

    <h2>13. Propriedade intelectual e marca</h2>
    <p>O ai.ther, sua marca, identidade visual, interface, documentação e demais ativos são protegidos por direitos de propriedade intelectual. Estes Termos não concedem qualquer direito sobre a marca, o nome ou os ativos proprietários do ai.ther, além do direito de uso do serviço conforme contratado.</p>

    <h2>14. Software de código aberto (AGPL-3.0)</h2>
    <p>O núcleo do ai.ther é uma versão modificada de software distribuído sob a licença GNU Affero General Public License, versão 3 (AGPL-3.0). O código-fonte correspondente à versão disponibilizada neste serviço pode ser obtido sem custo no <a href="{{ route('legal.source') }}">repositório público</a>, e o <a href="{{ route('legal.license') }}">texto da licença</a> rege o uso, a modificação e a distribuição desse código, inclusive a obrigação de disponibilizar o código-fonte correspondente a quem interagir remotamente com a versão modificada.</p>
    <p>A licença AGPL-3.0 não concede direitos sobre marcas, nomes ou ativos proprietários do ai.ther. Em caso de conflito entre estes Termos e a AGPL-3.0 quanto ao software por ela licenciado, a AGPL-3.0 prevalece.</p>

    <h2>15. Isenção de garantias</h2>
    <p>O serviço é fornecido "como está" e "conforme disponível". Na máxima extensão permitida pela lei, o ai.ther não oferece garantias expressas ou implícitas de comerciabilidade, adequação a um fim específico, não violação, disponibilidade ininterrupta, ausência de erros ou resultados esperados. Não garantimos que publicações serão aceitas, exibidas, entregues ou engajadas por qualquer rede social.</p>

    <h2>16. Limitação de responsabilidade</h2>
    <p>Na máxima extensão permitida pela lei, o ai.ther e seus administradores, empregados e parceiros não responderão por danos indiretos, incidentais, especiais, punitivos ou consequentes, incluindo lucros cessantes, perda de dados, perda de oportunidade, dano reputacional ou perda de engajamento, ainda que avisados da possibilidade.</p>
    <p>A responsabilidade total do ai.ther, por qualquer causa relacionada ao serviço, fica limitada ao valor efetivamente pago pelo usuário ao ai.ther nos 12 meses anteriores ao evento que deu origem à reclamação. As limitações desta cláusula não afastam responsabilidades que não possam ser excluídas ou limitadas pela legislação aplicável, incluindo as normas de defesa do consumidor quando cabíveis.</p>

    <h2>17. Indenização</h2>
    <p>Você se compromete a defender, indenizar e manter indene o ai.ther e seus administradores, empregados e parceiros de reclamações, ações, perdas, custos e honorários decorrentes de: (i) Conteúdo do Usuário; (ii) uso indevido do serviço; (iii) violação destes Termos ou de leis aplicáveis; (iv) violação de direitos de terceiros, inclusive propriedade intelectual e privacidade; ou (v) uso das contas, workspaces e integrações sob sua responsabilidade.</p>

    <h2>18. Suspensão e rescisão</h2>
    <p>Podemos suspender ou encerrar seu acesso, total ou parcialmente, com ou sem aviso, em caso de violação destes Termos, uso abusivo ou fraudulento, risco à segurança, inadimplência, exigência legal ou determinação de uma plataforma integrada.</p>
    <p>Você pode encerrar sua conta a qualquer momento pelos controles disponíveis ou pelo canal de contato. O encerramento não gera direito a reembolso de valores já pagos, salvo exigência legal. Após o encerramento, poderemos excluir o Conteúdo do Usuário, ressalvadas as obrigações legais de retenção e as cópias de backup por período limitado.</p>

    <h2>19. Alterações destes Termos</h2>
    <p>Podemos atualizar estes Termos para refletir mudanças legais, técnicas ou de produto. A versão vigente será publicada nesta página com a data da última atualização. Alterações materiais serão comunicadas por meio razoável e, quando exigido, mediante novo consentimento. O uso continuado após a vigência implica concordância com a versão atualizada.</p>

    <h2>20. Lei aplicável e foro</h2>
    <p>Estes Termos são regidos pelas leis da República Federativa do Brasil. Fica eleito o foro do domicílio do usuário consumidor, quando aplicável a legislação consumerista, ou, nos demais casos, o foro da comarca da sede do ai.ther no Brasil, com renúncia a qualquer outro, por mais privilegiado que seja.</p>

    <h2>21. Contato</h2>
    <p>Dúvidas sobre estes Termos e comunicações jurídicas: <a href="mailto:contato@ai.ther.social">contato@ai.ther.social</a>. Assuntos de privacidade e proteção de dados estão descritos na <a href="{{ route('legal.privacy') }}">Política de Privacidade</a>.</p>
@endsection
