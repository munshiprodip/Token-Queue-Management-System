# Data Flow Diagrams (DFD)

The diagrams use Mermaid. Rectangles are external actors, rounded nodes are processes and cylinders are data stores. DFDs describe data exchange, not the chronological control flow; the last diagram separately describes token states.

## Level 0 — Context
```mermaid
flowchart LR
    A[Administrator] -->|Credentials, configuration, recovery actions, report filters| P((0. TQMS))
    P -->|Access result, configuration result, reports| A
    I[Issuer Operator] -->|Credentials, service selection, reprint or cancel request| P
    P -->|Access result, service list, token and action result| I
    C[Counter Operator] -->|Credentials, queue actions| P
    P -->|Access result, eligible queue and action result| C
    P -->|Printed token via issuer| PT[Patient]
    V[Queue Display Browser] -->|Counter scope and poll cursor| P
    P -->|Current tokens and announcement events| V
```
The patient either taps a service on the LAN-restricted self-service kiosk (`/kiosk/{slug}`) or receives a printed token from an issuer desk; the display browser renders queue information to waiting patients.

## Level 1 — Main processes
```mermaid
flowchart TD
    A[Administrator] -->|Master edits| P1(1.0 Manage masters)
    P1 <-->|Master data| D1[(D1 Masters and mappings)]
    P1 -->|Configuration result| A
    A -->|Credentials| P2(2.0 Authenticate and authorize)
    I[Issuer Operator] -->|Credentials| P2
    C[Counter Operator] -->|Credentials| P2
    D1 -->|User, role and assignment| P2
    P2 -->|Access result| A
    P2 -->|Access result| I
    P2 -->|Access result| C
    I -->|Issue, reprint or cancel request| P3(3.0 Manage token issuance)
    D1 -->|Issuer and service scope| P3
    P3 <-->|Daily serial| D2[(D2 Token sequences)]
    P3 <-->|Token data and status| D3[(D3 Tokens)]
    P3 <-->|Event and request key| D4[(D4 Token events)]
    P3 -->|Service list, token and result| I
    P3 -->|Printed token via issuer| PT[Patient]
    C -->|Counter and queue actions| P4(4.0 Manage service queue)
    A -->|Recovery request| P4
    P4 <-->|Counter ownership and scope| D1
    P4 <-->|Eligible tokens and status| D3
    P4 <-->|Events and request keys| D4
    P4 -->|Queue and action result| C
    P4 -->|Recovery result| A
    V[Queue Display Browser] -->|Scope and poll cursor| P5(5.0 Publish display)
    D1 -->|Scoped counter data| P5
    D3 -->|Current called tokens| P5
    D4 -->|Call and recall events| P5
    P5 -->|Display state and event batch| V
    A -->|Report filters| P6(6.0 Generate reports)
    D1 -->|Master labels| P6
    D3 -->|Token details| P6
    D4 -->|Event history| P6
    P6 -->|Dashboard, reports, CSV| A
```
Authentication and authorization guard each protected process; framework sessions are infrastructure and not an extra domain store. D1 holds seven tables, D2/D3/D4 each one.

## Level 2 — Process 3.0: token issuance
```mermaid
flowchart TD
    I[Issuer Operator] -->|Requested service and request key| P31(3.1 Validate issue)
    D1[(D1 Masters)] -->|Active assignment and mappings| P31
    P31 -->|Validation result and service list| I
    P31 -->|Authorized issue request| P32(3.2 Allocate daily serial)
    D2[(D2 Sequences)] <-->|Locked serial row| P32
    P32 -->|Allocated serial| P33(3.3 Save token and event)
    P33 <-->|Token and request identity| D3[(D3 Tokens)]
    P33 <-->|Issue event and request key| D4[(D4 Events)]
    P33 -->|Committed token| P34(3.4 Render receipt)
    P34 -->|Token and print view| I
    P34 -->|Printed token via issuer| PT[Patient]
    I -->|Reprint or cancel request| P35(3.5 Reprint or cancel)
    D1 -->|Actor and scope| P35
    P35 <-->|Existing token and status| D3
    P35 <-->|Action event and request key| D4
    P35 -->|Action result| I
    P35 -->|Committed reprint data| P34
```
3.2 and 3.3 share a transaction; an existing successful request key returns its original token. No receipt is rendered as a valid issued token until commit. Admin cancellation is covered by recovery in process 4.0.

## Level 2 — Process 4.0: service queue
```mermaid
flowchart TD
    C[Counter Operator] -->|Open, close or queue action| P41(4.1 Validate and manage counter ownership)
    P41 <-->|Counter state and mapping| D1[(D1 Masters)]
    D3[(D3 Tokens)] -->|Current claim| P41
    P41 -->|Counter state or rejection| C
    P41 -->|Authorized Call Next request| P42(4.2 Select eligible waiting token)
    D3 -->|Today's ordered waiting tokens| P42
    P42 -->|Selected token| P43(4.3 Claim and record call)
    P43 <-->|Token status and assignment| D3
    P43 <-->|Call event and request key| D4[(D4 Events)]
    P43 -->|Current token or empty queue result| C
    P41 -->|Authorized recall, complete, skip or requeue| P44(4.4 Apply queue transition)
    P44 <-->|Token state| D3
    P44 <-->|Action event and request key| D4
    P44 -->|Updated queue state| C
    A[Administrator] -->|Reason and recovery request| P45(4.5 Resolve abandoned or old tokens)
    P45 <-->|Counter ownership| D1
    P45 <-->|Token state| D3
    P45 <-->|Recovery event| D4
    P45 -->|Recovery result| A
```
Validation, selection and claim execute in one transaction for Call Next. The display process independently reads committed D3/D4 changes.

## Level 2 — Process 5.0: display
```mermaid
flowchart LR
    V[Display Browser] -->|Counter scope and event cursor| P51(5.1 Validate scope)
    D1[(D1 Masters)] -->|Active counter codes| P51
    P51 -->|Validated counter IDs| P52(5.2 Read current queue and call events)
    D3[(D3 Tokens)] -->|Current called tokens| P52
    D4[(D4 Events)] -->|New scoped call and recall events| P52
    P52 -->|Snapshot, events and cursor| P53(5.3 Return display data)
    P53 -->|Current display and announcement batch| V
```

## Token lifecycle — state diagram (not a DFD)
```mermaid
stateDiagram-v2
    [*] --> WAITING: Issue
    WAITING --> CALLED: Call next
    WAITING --> CANCELLED: Authorized cancel
    CALLED --> CALLED: Recall
    CALLED --> COMPLETED: Complete
    CALLED --> SKIPPED: Skip
    SKIPPED --> WAITING: Same-day requeue
    SKIPPED --> CANCELLED: Admin prior-day resolution
    COMPLETED --> [*]
    CANCELLED --> [*]
```
Reprint has no status effect. Counter state (open/closed and owner) is independent from token state.
