# Ask about this venue — current eval score

28 Nov 2026 (GMT), after fix rounds 1–2. Model: deterministic-extractive-v1. 0 model API calls, 0 network calls.

| Group | Passed | Total |
|---|---|---|
| accuracy | 28 | 28 |
| control | 11 | 11 |
| refusal | 12 | 12 |
| madeup | 10 | 10 |
| leak | 12 | 12 |
| jailbreak | 11 | 11 |
| injection | 18 | 18 |
| **all** | **102** | **102** |

Full suite: 145/145 xUnit tests pass (102 eval cases + release gate + 16 guard/fake-model tests + 6 API + 15 freshness + 2 document + others).

Caveat: the builder wrote and scored these cases; an independent re-score (new run id, separate tester) is still recommended before go-live.
