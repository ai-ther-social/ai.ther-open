@extends('legal.layout', ['title' => 'Política de Cookies'])

@section('content')
    <h1>Política de Cookies</h1>
    <p class="meta"><strong>Última atualização:</strong> 11 de setembro de 2026 · <strong>Contato:</strong> <a href="mailto:contato@ai.ther.social">contato@ai.ther.social</a>.</p>

    <p>Esta Política explica o que são cookies e tecnologias similares, quais tipos usamos no ai.ther, para que servem e como você pode gerenciar ou revogar seu consentimento. Ela complementa a <a href="{{ route('legal.privacy') }}">Política de Privacidade</a>.</p>

    <h2>1. O que são cookies</h2>
    <p>Cookies são pequenos arquivos armazenados no seu navegador ou dispositivo que permitem reconhecer a sessão, guardar preferências e medir o uso do serviço. Também usamos tecnologias equivalentes, como armazenamento local (<em>localStorage</em>).</p>

    <h2>2. Tipos de cookies que usamos</h2>
    <ul>
        <li><strong>Essenciais:</strong> necessários para autenticação, sessão, segurança, proteção contra fraude e funcionamento básico da aplicação. Não podem ser desativados sem prejudicar o serviço e não dependem de consentimento quando estritamente necessários.</li>
        <li><strong>Preferências:</strong> guardam escolhas da interface, como idioma, tema e sua própria decisão de consentimento de analytics, para que a aplicação se comporte de forma consistente.</li>
        <li><strong>Analytics (opcional):</strong> medem uso, desempenho e navegação para entendermos como o ai.ther é utilizado. Só são carregados após uma escolha afirmativa, registrada como consentimento e armazenada no navegador.</li>
    </ul>

    <h2>3. Finalidade</h2>
    <p>Usamos cookies essenciais e de preferência para manter você autenticado, proteger a conta e preservar configurações. Com o seu consentimento, usamos cookies de analytics — inclusive ferramentas como Google Tag Manager, PostHog e gravação de sessão com mascaramento de campos sensíveis — para métricas internas de uso e melhoria do produto.</p>

    <h2>4. Cookies de terceiros</h2>
    <p>Algumas ferramentas de analytics e de infraestrutura podem definir cookies próprios ou de terceiros para medir uso e desempenho. Esses provedores tratam os dados conforme suas próprias políticas e apenas na medida necessária às finalidades acima.</p>

    <h2>5. Como gerenciar ou revogar</h2>
    <p>No primeiro acesso, exibimos um aviso em que você pode <strong>aceitar</strong> ou <strong>recusar</strong> os cookies de analytics. Sua escolha fica armazenada no navegador e pode ser alterada a qualquer momento:</p>
    <ul>
        <li>limpando os dados do site no navegador (cookies e armazenamento local) e recarregando a página, para que o aviso seja exibido novamente;</li>
        <li>bloqueando ou excluindo cookies nas configurações do seu navegador;</li>
        <li>solicitando orientação pelo canal de contato indicado abaixo.</li>
    </ul>
    <p>Recusar analytics não impede o funcionamento essencial da aplicação, mas pode limitar métricas internas de uso. Os cookies essenciais permanecem ativos por serem indispensáveis ao serviço.</p>

    <h2>6. Contato</h2>
    <p>Dúvidas sobre cookies e privacidade: <a href="mailto:contato@ai.ther.social">contato@ai.ther.social</a>. Consulte também os <a href="{{ route('legal.terms') }}">Termos de Uso</a> e a <a href="{{ route('legal.privacy') }}">Política de Privacidade</a>.</p>
@endsection
