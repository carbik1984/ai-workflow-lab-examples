# n8n Course #5 – Error Handling: Retry On Fail, Error Workflow, Retry Failed Runs

Video: https://youtu.be/9WLWa9TOT7A

The email sorter from [#4](../04-ai-sort-emails/) gets ready for real use:

- **Retry On Fail** – short outages (Claude "overloaded", Google rate limits) fix themselves
- **an error workflow** – every failed run lands in an `Errors` sheet, with a link to the failed execution
- **urgent alerts** – emails with urgency `high` send an alert with Gmail, and a filter stops the alert loop
- **retry a failed run** – fix the workflow, then **Retry with current version**. No email gets lost.

```
Gmail Trigger → Basic LLM Chain → Append row in sheet → If (urgency = high) → Gmail: Send a message

Error Trigger → Append row in sheet (Errors)        ← "05 - Error handler", runs when the workflow above fails
```

You need the finished workflow and the credentials from [#4](../04-ai-sort-emails/) (Gmail test inbox, Anthropic, Google Sheets).

## Files

| File | What it is |
|---|---|
| [05-Sort-customer-emails-production-ready.json](05-Sort-customer-emails-production-ready.json) | the email workflow from #4 + Retry On Fail, If, Gmail alert and the `-subject:URGENT` filter |
| [05-Error-handler.json](05-Error-handler.json) | the error workflow: Error Trigger → a new row in the `Errors` sheet |

**Import:** in n8n, create a new workflow → menu **⋯** next to the workflow name → **Import from File**.
Then, in both workflows:
- choose your credentials in every node with a ⚠ (Gmail Trigger, Anthropic Chat Model, Google Sheets, Gmail),
- paste the URL of **your** sheet (the files contain `PASTE-YOUR-GOOGLE-SHEET-URL-HERE`) and choose the sheet again,
- in **Send a message**, put your **test inbox** address in **To** (the file contains `PASTE-YOUR-TEST-INBOX@gmail.com`),
- the link between the two workflows is not in the files – set it in step 4 below.

## 1. Copy the workflow and turn on Retry On Fail

Open `04 - Sort customer emails with AI` → menu **⋯** → **Duplicate** → name: `05 - Sort customer emails (production ready)`.
(Unpublish the #4 workflow – two published workflows would both process every new email.)

In **Basic LLM Chain** → tab **Settings** → **Retry On Fail: on** → Max Tries `3`, Wait Between Tries `5000` ms.
The same in **Append row in sheet**. Save.

Retry On Fail helps with **short** problems. A permanent error (for example a wrong sheet URL) still fails –
3 tries, about 14 seconds – and that's what the error workflow is for.

## 2. The Errors sheet

In your `Hilltop Pets - support` sheet, add a new tab (**+** at the bottom) → rename it to `Errors`.
Copy this line (the columns are separated by tabs), click cell **A1 once** and press **Ctrl+V**:
```
Time	Workflow	Node	Error	Execution URL
```

## 3. The error workflow

**Create workflow** → name it `05 - Error handler`.

- First step: **Error Trigger**. It starts when a workflow that uses this handler fails.
  Click **Fetch Test Event** – it gives you example data (workflow name, failed node, error message, execution URL).
- Next step: **Google Sheets → Append row in sheet** → Document **By URL**, Sheet `Errors`,
  Mapping Column Mode **Map Each Column Manually**. Drag the fields from the **INPUT** panel, or paste:

| Column | Value |
|---|---|
| Time | `{{ $now }}` |
| Workflow | `{{ $json.workflow.name }}` |
| Node | `{{ $json.execution.lastNodeExecuted }}` |
| Error | `{{ $json.execution.error.message }}` |
| Execution URL | `{{ $json.execution.url }}` |

- **Execute step** → the example error is in the sheet. Close the node and **save**.

## 4. Connect the two workflows

- ⚠ **n8n 2: the error workflow must be published**, otherwise you can't select it. → **Publish** the error handler.
- Back in the email workflow: menu **⋯** at the top → **Settings** → **Error Workflow** → `05 - Error handler` → **Save**.

From now on, every failed run lands in the `Errors` sheet. **Only real (production) runs** – not when you test in the editor.

## 5. Urgent email alerts

After **Append row in sheet**, add an **If** node:
- `{{ $json.Urgency }}` **is equal to** `high` (exactly `high`, lowercase – the same as the AI output).
- **Execute step** – the spam email from #4 has urgency `low`, so it goes to the **false** branch.

On the **true** branch: **Gmail → Send a message**:

| Field | Value |
|---|---|
| To | your test inbox |
| Subject | `URGENT {{ $('Append row in sheet').item.json.Subject }}` |
| Email Type | Text |
| Message | `{{ $('Append row in sheet').item.json.Summary }}` |
| Options → Append n8n Attribution | **off** (no "sent by n8n" line at the end) |

### Stop the alert loop

The alert goes to the **same inbox** the Gmail Trigger reads. n8n would sort its own alert – as urgent again – and send another alert.
In the **Gmail Trigger** → **Add Filter → Search**:
```
-subject:URGENT
```
It's normal Gmail search: only emails **without** URGENT in the subject.

## 6. Go live and test

Save → **Publish**. The Production Checklist shows a green tick: error notifications are set up.
Send email #5 from [04-test-emails.md](../04-ai-sort-emails/04-test-emails.md) (Emma – wrong item). After about a minute:
a new row in `Sheet1` (Emma Clarke, complaint, high) and an **URGENT** alert in the inbox. The alert doesn't come back into the sheet.

## 7. Break it, fix it, retry it

1. In **Append row in sheet**, change the **sheet ID** in the URL (the long part after `/d/`).
   Just adding a letter at the end breaks nothing – n8n reads only the ID. Save → **Publish**.
   ⚠ Changes in a published workflow go live **only after you publish again**.
2. Send email #3 (Laura – broken dog bed). **Executions:** the run takes longer (3 tries), then **Error** in **Append row in sheet**.
   The `Errors` sheet has a new row: workflow, node, error and a link to the execution.
3. Fix: copy your sheet URL from the browser, paste it back into the node → **Publish**.
4. Laura's email is not lost – but the Gmail Trigger picks up only **new** emails, so it won't take it again.
   **Executions** → the failed run → **Retry** (↻) → **Retry with current version**.
   ("Original version" would fail again – it still has the wrong sheet ID.)
5. **Retry successful** – Laura is in the sheet (complaint, high) and the URGENT alert is in the inbox.

### Problems?

| Problem | Fix |
|---|---|
| `05 - Error handler` is not in the Error Workflow list | publish the error handler first (n8n 2) |
| nothing appears in `Errors` after a failed test | the error workflow runs only for **production** runs – test with a real email, not with Execute in the editor |
| endless URGENT alerts | add the `-subject:URGENT` filter to the Gmail Trigger |
| `The provided authorization grant is invalid…` | Google app in Testing mode → the sign-in expires after 7 days → open the credential → **Reconnect** (see [#4](../04-ai-sort-emails/#problems)) |
| the error workflow doesn't run at all | it won't catch a workflow that is **unpublished** – nothing runs, so nothing fails. Check Overview now and then |

**Cost:** every email = one call to Claude Haiku (a fraction of a cent). When you're done testing: **Published ▾ → Unpublish**.

---

Our first mini project is done – from a single webhook to an AI support inbox that runs on its own.
Next: **#6 – RAG**: the AI answers from your own company documents.
