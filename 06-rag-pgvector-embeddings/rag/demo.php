<?php
// Connect to Postgres - the password comes from .env through Docker
$db = new PDO('pgsql:host=postgres;dbname=rag', 'rag', getenv('DB_PASSWORD'));
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Turn text into a vector (768 numbers) with Ollama
function embed(string $text): string
{
    $response = file_get_contents('http://ollama:11434/api/embed', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/json',
            'content' => json_encode(['model' => 'nomic-embed-text', 'input' => $text]),
        ],
    ]));
    $vector = json_decode($response, true)['embeddings'][0];
    return '[' . implode(',', $vector) . ']';
}

// Hilltop Pets knowledge - saved only once, when the table is empty
$sentences = [
    'Our shop is open Monday to Friday from 9 am to 6 pm.',
    'If your dog stops eating, try our sensitive stomach dog food or ask a vet.',
    'Damaged products can be returned within 30 days for a full refund.',
    'Shipping is free for orders over 50 euros.',
    'Our cat litter is made from natural clay and controls odor.',
];

if ($db->query('SELECT count(*) FROM sentences')->fetchColumn() == 0) {
    $insert = $db->prepare('INSERT INTO sentences (content, embedding) VALUES (?, ?::vector)');
    foreach ($sentences as $sentence) {
        $insert->execute([$sentence, embed($sentence)]);
        echo "Saved: $sentence\n";
    }
}

// Find the 3 sentences closest in meaning to the question
$question = $argv[1] ?? 'My puppy refuses meals';
$search = $db->prepare('SELECT content, embedding <=> ?::vector AS distance FROM sentences ORDER BY distance LIMIT 3');
$search->execute([embed($question)]);

echo "\nQuestion: $question\n";
foreach ($search as $row) {
    printf("%.3f  %s\n", $row['distance'], $row['content']);
}
