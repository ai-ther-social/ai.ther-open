@extends('legal.layout', ['title' => 'Política de Privacidade'])

@section('content')
    <h1>Política de Privacidade</h1>
    <p class="meta"><strong>Última atualização:</strong> 27 de setembro de 2026 · <strong>Encarregado de dados e contato:</strong> <a href="mailto:contato@ai.ther.social">contato@ai.ther.social</a>.</p>

    <p>Esta Política de Privacidade descreve como o ai.ther trata dados pessoais no uso da plataforma, em conformidade com a Lei Geral de Proteção de Dados (Lei nº 13.709/2018 — LGPD). Ao utilizar o serviço, você declara estar ciente das práticas aqui descritas.</p>

    <h2>1. Controlador e operador</h2>
    <p>O ai.ther atua como <strong>controlador</strong> dos dados pessoais tratados para criar e administrar a conta, faturar, prestar suporte, proteger a plataforma e cumprir obrigações legais.</p>
    <p>Em relação aos dados que você insere como conteúdo de clientes, contatos ou audiências, o ai.ther atua como <strong>operador</strong>, tratando esses dados conforme as instruções do usuário. Nesse caso, o usuário (ou a organização que ele representa) é o controlador e deve se responsabilizar por base legal, avisos e demais obrigações perante os titulares.</p>

    <h2>2. Categorias de dados tratados</h2>
    <ul>
        <li><strong>Cadastro e autenticação:</strong> nome, e-mail, senha (armazenada de forma protegida), foto de perfil, preferências de idioma e identificadores de login social.</li>
        <li><strong>Workspace e equipe:</strong> nome da organização, função, vínculo com membros, convites e registros de permissão.</li>
        <li><strong>Conteúdo e mídia:</strong> textos, imagens, vídeos, materiais e demais arquivos enviados ou gerados no uso da plataforma.</li>
        <li><strong>Integrações:</strong> tokens de acesso e identificadores fornecidos por redes sociais conectadas, necessários para publicar e consultar métricas em seu nome.</li>
        <li><strong>Uso:</strong> publicações, agendamentos, automações, consumo de créditos, interações com recursos e preferências.</li>
        <li><strong>Cobrança:</strong> identificadores de cliente e assinatura, status de pagamento e histórico de faturas. Dados completos de cartão são tratados pelo provedor de pagamentos.</li>
        <li><strong>Suporte:</strong> mensagens, anexos e histórico de atendimento.</li>
        <li><strong>Logs e segurança:</strong> endereço IP, data e hora de acesso, dispositivo, navegador e registros técnicos de segurança.</li>
        <li><strong>Analytics opcional:</strong> dados de uso e navegação coletados somente mediante consentimento.</li>
    </ul>

    <h2>3. Bases legais</h2>
    <p>Tratamos dados pessoais com fundamento em:</p>
    <ul>
        <li><strong>Execução de contrato:</strong> para fornecer, manter e cobrar o serviço contratado.</li>
        <li><strong>Legítimo interesse:</strong> para segurança, prevenção a fraude e abuso, melhoria do produto e suporte.</li>
        <li><strong>Consentimento:</strong> para analytics opcionais e comunicações que dependam de consentimento, revogável a qualquer momento.</li>
        <li><strong>Obrigação legal ou regulatória:</strong> para cumprir exigências fiscais, contábeis, judiciais e de proteção de dados.</li>
        <li><strong>Exercício regular de direitos:</strong> para defesa em processos administrativos ou judiciais.</li>
    </ul>

    <h2>4. Finalidades</h2>
    <p>Os dados são tratados para autenticar usuários; operar workspaces e permissões; criar, agendar e publicar conteúdo solicitado; manter integrações; processar cobrança e assinaturas; aplicar limites e créditos; prestar suporte; prevenir fraude, abuso e incidentes de segurança; cumprir obrigações legais; e aprimorar o serviço e sua segurança. Analytics opcionais só são ativados após consentimento.</p>

    <h2>5. Compartilhamento e subprocessadores</h2>
    <p>Compartilhamos dados com operadores necessários à prestação do serviço, incluindo, conforme aplicável:</p>
    <ul>
        <li>processadores de pagamento, como o <strong>Stripe</strong>, para assinaturas e cobrança;</li>
        <li>provedores de e-mail transacional, como <strong>Resend</strong>, para notificações e autenticação;</li>
        <li>provedores de <strong>hospedagem e infraestrutura</strong> em nuvem;</li>
        <li>provedores externos de <strong>inteligência artificial</strong>, para executar os recursos de geração e assistência solicitados;</li>
        <li>serviços de <strong>monitoramento, segurança e analytics</strong>, incluindo análise de uso opcional;</li>
        <li>as próprias <strong>redes sociais conectadas</strong>, quando você autoriza a publicação ou a leitura de dados.</li>
    </ul>
    <p>Não vendemos dados pessoais. Também podemos compartilhar dados para cumprir ordem legal, proteger direitos e segurança, ou em reorganização societária, sempre com medidas de proteção adequadas.</p>
    <p><strong>Como funcionam os recursos de IA:</strong> quando você solicita geração, revisão, humanização ou regeneração de conteúdo, enviamos ao provedor de IA configurado o comando e as informações necessárias à tarefa, que podem incluir texto do post ou da automação, nome e descrição da marca, tom de voz, conteúdo atual, palavras-chave e instruções de imagem. A análise de marca pode enviar texto extraído do site informado. Imagens geradas pelo serviço também passam pelo provedor de imagens configurado. O provedor pode variar conforme o recurso e a configuração do serviço; o conteúdo não é enviado a todos os provedores simultaneamente. Não enviamos deliberadamente senhas, dados completos de cartão ou tokens de acesso às redes sociais como parte desses comandos.</p>
    <p>O tratamento de entradas e saídas pelos provedores externos depende do plano e dos termos aplicáveis a cada um. <strong>Uma cota de API gratuita pode permitir o uso de comandos e respostas para melhoria de modelos e revisão humana.</strong> Por exemplo, o Google informa essa condição para a cota não paga da Gemini API e orienta a não enviar dados pessoais, sensíveis ou confidenciais; nas condições pagas, declara que não usa comandos e respostas para melhorar seus produtos. Antes de utilizar recursos de IA com dados de terceiros, verifique se você possui autorização para esse envio e não inclua informações desnecessárias. Para saber qual provedor e modalidade de tratamento estão em uso, entre em contato pelo e-mail indicado nesta Política.</p>
    <p><strong>Transferência internacional:</strong> alguns subprocessadores estão localizados fora do Brasil. Nesses casos, adotamos salvaguardas contratuais e técnicas compatíveis com a LGPD, incluindo cláusulas-padrão e avaliação do nível de proteção.</p>

    <h2>6. Retenção e exclusão</h2>
    <p>Mantemos os dados pelo tempo necessário às finalidades descritas, ao cumprimento de obrigações legais, à prevenção de fraude e à resolução de disputas. Como a plataforma opera com backups e ciclos de faturamento, alguns registros podem permanecer por um período adicional limitado até serem sobrescritos ou eliminados de forma segura.</p>
    <p>Ao encerrar a conta, os dados são excluídos ou anonimizados conforme a necessidade, ressalvadas as hipóteses de guarda obrigatória previstas em lei. Solicitações de exclusão podem ser feitas pelo contato indicado nesta política.</p>

    <h2>7. Direitos do titular</h2>
    <p>Nos termos da LGPD, você pode solicitar, a qualquer momento:</p>
    <ul>
        <li>confirmação da existência de tratamento e acesso aos dados;</li>
        <li>correção de dados incompletos, inexatos ou desatualizados;</li>
        <li>anonimização, bloqueio ou eliminação de dados desnecessários, excessivos ou tratados em desconformidade;</li>
        <li>portabilidade, na forma da regulamentação aplicável;</li>
        <li>informação sobre compartilhamentos e sobre a possibilidade de não fornecer consentimento;</li>
        <li>revogação do consentimento;</li>
        <li>oposição a tratamentos fundamentados em hipóteses legais específicas, quando cabível.</li>
    </ul>
    <p>Para exercer seus direitos, envie a solicitação para <a href="mailto:contato@ai.ther.social">contato@ai.ther.social</a>. Podemos solicitar informações adicionais para confirmar sua identidade e proteger os dados. Responderemos conforme os prazos e as condições previstos na LGPD.</p>

    <h2>8. Segurança</h2>
    <p>Adotamos medidas técnicas e organizacionais adequadas para proteger os dados, incluindo controle de acesso, criptografia de credenciais de integração, registros de auditoria e monitoramento. Nenhuma medida é totalmente infalível; pedimos que você mantenha suas credenciais em segurança e nos comunique qualquer suspeita de incidente.</p>

    <h2>9. Cookies</h2>
    <p>Utilizamos cookies e tecnologias similares para sessão, segurança, preferências e, mediante consentimento, para analytics. Detalhes sobre tipos, finalidades e como gerenciar ou revogar sua escolha estão na <a href="{{ route('legal.cookies') }}">Política de Cookies</a>.</p>

    <h2>10. Menores</h2>
    <p>O serviço não se destina a menores de 18 anos ou a pessoas legalmente incapazes, e não coletamos intencionalmente seus dados. Se identificarmos esse tipo de coleta, os dados serão eliminados conforme a legislação aplicável.</p>

    <h2>11. Incidentes de segurança</h2>
    <p>Em caso de incidente de segurança relevante, adotaremos medidas de contenção e investigação e comunicaremos os titulares e a Autoridade Nacional de Proteção de Dados (ANPD) quando exigido pela LGPD, prestando as informações disponíveis sobre o ocorrido.</p>

    <h2>12. Alterações desta política</h2>
    <p>Podemos atualizar esta política para refletir mudanças legais, técnicas ou operacionais. A versão vigente será publicada nesta página com a data da última atualização e, quando a alteração for material, poderá haver comunicação complementar ou novo consentimento.</p>

    <h2>13. Encarregado e contato</h2>
    <p>Solicitações de titulares, dúvidas sobre privacidade e comunicações à ANPD podem ser encaminhadas ao encarregado pelo tratamento de dados pelo e-mail <a href="mailto:contato@ai.ther.social">contato@ai.ther.social</a>. Consulte também os <a href="{{ route('legal.terms') }}">Termos de Uso</a>.</p>
@endsection
