# RAG from Scratch #1 – Local Semantic Search with pgvector + Ollama Embeddings

Video: https://youtu.be/sqWWY5mFlP8 (published Wed 23 Dec 2026, 17:00 CET)

"My puppy refuses meals" finds "If your dog stops eating…" – **no word in common**, found by meaning.
This is step 1 of RAG (find the right parts of your documents), built by hand: Postgres + pgvector,
Ollama embeddings and a short PHP script. Everything runs locally in Docker – free, no API key.
Later in the course we do the same in n8n.

## Files

```
06-rag-pgvector-embeddings/
├── n8n/
│   ├── compose.yaml      ← n8n + postgres (pgvector) + ollama + php
│   ├── .env.example      ← copy to .env, change the password
│   └── php/Dockerfile    ← official PHP + the Postgres driver
└── rag/
    └── demo.php          ← save 5 sentences, search by meaning
```

Every file has comments that explain each line.

## Steps

You need **Docker Desktop** running (see [#1](../01-install-n8n/)).
Run all commands in the `n8n` folder.

1. Copy `.env.example` to `.env` and change the password.
2. Start the database:
   ```
   docker compose up -d postgres
   docker compose exec postgres psql -U rag -c "CREATE EXTENSION IF NOT EXISTS vector;"
   docker compose exec postgres psql -U rag -c "SELECT extversion FROM pg_extension WHERE extname = 'vector';"
   ```
3. Start Ollama and download the embedding model (~270 MB, only once):
   ```
   docker compose up -d ollama
   docker compose exec ollama ollama pull nomic-embed-text
   ```
4. First embedding – one sentence becomes 768 numbers (Windows cmd):
   ```
   curl http://127.0.0.1:11435/api/embed -d "{\"model\":\"nomic-embed-text\",\"input\":\"My dog won't eat his food\"}"
   ```
5. Build and start PHP, check the driver:
   ```
   docker compose up -d --build php
   docker compose exec php php -m
   ```
   In the list you should see `pdo_pgsql`.
6. Create the table – `vector(768)` = the same length as the embeddings:
   ```
   docker compose exec postgres psql -U rag -c "CREATE TABLE sentences (id serial PRIMARY KEY, content text NOT NULL, embedding vector(768));"
   ```
7. Run the demo:
   ```
   docker compose exec php php demo.php
   docker compose exec php php demo.php "Can I send back a broken leash?"
   docker compose exec php php demo.php "When are you open on Saturday?"
   ```

Result from the video (smaller number = closer meaning):
```
Question: My puppy refuses meals
0.351  If your dog stops eating, try our sensitive stomach dog food or ask a vet.
0.610  Shipping is free for orders over 50 euros.
0.657  Our cat litter is made from natural clay and controls odor.
```
The last question finds the opening hours – but Saturday is not there. **Finding ≠ answering.**
That's the next episode: real documents + an AI answer with a source.

Recorded with pgvector 0.8.7 (Postgres 18), Ollama 0.40.19, nomic-embed-text, PHP 8.5.

## Common problems

| Problem | Fix |
|---|---|
| `ports are not available … 11434` | Ollama for Windows already uses 11434. In compose.yaml use `"127.0.0.1:11435:11434"` (already in this file). |
| `failed to execute bake: read |0: file already closed` (Windows) | The image is OK. Run `docker compose up -d php` again. |
| `no such service: postgres` | Save compose.yaml first – Docker reads the file from disk. |
| A different embedding model | It gives a different vector length – change `vector(768)` and embed everything again. Use the same model for documents and questions. |

## FAQ

**Why `ollama` twice in `docker compose exec ollama ollama pull`?**
The first `ollama` is the **service** in compose.yaml, the second is the **program** inside the container.
Same as `docker compose exec postgres psql` (service `postgres`, program `psql`) and
`docker compose exec php php demo.php` (service `php`, program `php`).

**Port 11435 or 11434?**
`"127.0.0.1:11435:11434"` = Windows port : port inside Docker. From Windows (curl) use 11435.
Containers talk to each other inside Docker by service name and the inside port – that's why demo.php calls `http://ollama:11434`.

**Where is the password?**
Only in `.env`. compose.yaml reads it (`${POSTGRES_PASSWORD}`) and gives it to PHP as `DB_PASSWORD` – it's not in the code.
