# Comprehensive Agent Test Command Flow Chart

## Overall Test Command Architecture

```mermaid
graph TB
    subgraph "Test Command"
        CAT[ComprehensiveAgentTest<br/>test:comprehensive-agents]
    end

    subgraph "Test Components"
        CD[Cleanup Test Data]
        TS[Test Scenarios]
        EC[Existing Conversation Test]
        FS[Final Summary]
    end

    subgraph "Core Service Under Test"
        KCS[KafkaConsumerService<br/>via Reflection]
    end

    subgraph "Redis Storage"
        R1[Agent Data<br/>agent:*]
        R2[Conversation Mapping<br/>conversation:*]
        R3[Agent Messages<br/>agent:*:messages]
        R4[Priority Queues<br/>pending_messages_*]
    end

    CAT --> CD
    CAT --> TS
    CAT --> EC
    CAT --> FS
    TS --> KCS
    EC --> KCS
    KCS --> R1
    KCS --> R2
    KCS --> R3
    KCS --> R4
```

## Main Test Execution Flow

```mermaid
flowchart TD
    Start([Test Command Started]) --> Info[Display Test Header<br/>🚀 Comprehensive Agent Test]

    Info --> Cleanup[🧹 Cleanup Test Data]

    Cleanup --> DefineScenarios[Define Test Scenarios<br/>- WhatsApp Message<br/>- Email Message<br/>- Facebook Message<br/>- Instagram Message<br/>- Website Message]

    DefineScenarios --> LoopStart{For Each Scenario}

    LoopStart -->|Next Scenario| DisplayScenario[Display Scenario Info<br/>Show scenario name and separator]
    DisplayScenario --> ProcessTest[Process Test Message]
    ProcessTest --> ShowState[Show System State]
    ShowState --> CheckMore{More Scenarios?}

    CheckMore -->|Yes| LoopStart
    CheckMore -->|No| ExistingTest[🔄 Test Existing Conversation<br/>Use same conversationId]

    ExistingTest --> ProcessExisting[Process Existing Message]
    ProcessExisting --> FinalSummary[📋 Show Final Summary]

    FinalSummary --> Complete([✅ Test Completed])
```

## Test Data Cleanup Flow

```mermaid
flowchart TD
    StartCleanup([Cleanup Test Data]) --> CleanConv[Clean Conversation Mappings<br/>Delete conversation:* keys]

    CleanConv --> CleanQueues[Clean Priority Queues<br/>- pending_messages_high<br/>- pending_messages_medium<br/>- pending_messages_low]

    CleanQueues --> CleanLegacy[Clean Legacy Queue<br/>pending_messages]

    CleanLegacy --> CleanAgentMsg[Clean Agent Message Queues<br/>agent:*:messages]

    CleanAgentMsg --> LogSuccess[✅ Log: Test data cleaned]

    LogSuccess --> EndCleanup([Cleanup Complete])
```

## Individual Message Processing Flow

```mermaid
flowchart TD
    StartProcess([Process Test Message]) --> CreateConsumer[Create KafkaConsumerService<br/>with test-topic]

    CreateConsumer --> CreateReflection[Create Reflection Class<br/>for private method access]

    CreateReflection --> ValidateMsg[Validate Message<br/>validateRequiredFields()]

    ValidateMsg -->|Valid| HandleConv[Handle Conversation Logic<br/>handleConversationTypeLogic()]
    ValidateMsg -->|Invalid| LogValidationError[❌ Log: Message validation failed]

    HandleConv --> ProcessValidated[Process Validated Message<br/>processValidatedMessage()]

    ProcessValidated --> CheckResult{Check Assignment Result}

    CheckResult -->|Agent Assigned| ShowAgentInfo[✅ Show Agent Assignment<br/>- Agent ID<br/>- Agent Type<br/>- Status<br/>- Available Scope<br/>- Contact Types<br/>- Message Count]

    CheckResult -->|No Agent| ShowQueueInfo[⚠️ Show Queue Status<br/>- Message queued<br/>- Pending count]

    ShowAgentInfo --> EndProcess([Process Complete])
    ShowQueueInfo --> EndProcess
    LogValidationError --> EndProcess
```

## Test Scenarios Data Structure

```mermaid
graph TD
    subgraph "Test Message Sources"
        subgraph "WhatsApp"
            W1[source: whatsapp<br/>conversationId: whatsapp_conv_001<br/>conversationType: new<br/>sender: 8801847270265]
        end

        subgraph "Email"
            E1[source: email<br/>conversationId: email_conv_001<br/>conversationType: new<br/>sender: user@example.com<br/>Weight: 2]
        end

        subgraph "Facebook"
            F1[source: facebook<br/>conversationId: facebook_conv_001<br/>conversationType: new<br/>sender: facebook_user_123]
        end

        subgraph "Instagram"
            I1[source: instagram<br/>conversationId: instagram_conv_001<br/>conversationType: new<br/>sender: insta_user_456]
        end

        subgraph "Website"
            WS1[source: website<br/>conversationId: website_conv_001<br/>conversationType: new<br/>sender: web_visitor_789]
        end

        subgraph "Existing Conversation"
            EX1[source: whatsapp<br/>conversationId: whatsapp_conv_001<br/>conversationType: old<br/>sender: 8801847270265]
        end
    end
```

## System State Monitoring Flow

```mermaid
flowchart TD
    StartMonitor([Show System State]) --> InitCounters[Initialize Agent Counters<br/>available = 0<br/>occupied = 0<br/>offline = 0<br/>break = 0]

    InitCounters --> LoopAgents[Loop Through Agents 1-10]

    LoopAgents --> GetAgentData[Get Agent Data from Redis<br/>agent:{i}]

    GetAgentData --> CheckStatus{Agent Status?}

    CheckStatus -->|AVAILABLE| IncAvailable[available++]
    CheckStatus -->|OCCUPIED| IncOccupied[occupied++]
    CheckStatus -->|OFFLINE| IncOffline[offline++]
    CheckStatus -->|BREAK| IncBreak[break++]

    IncAvailable --> CheckMore{More Agents?}
    IncOccupied --> CheckMore
    IncOffline --> CheckMore
    IncBreak --> CheckMore

    CheckMore -->|Yes| LoopAgents
    CheckMore -->|No| DisplayCounts[📊 Display Agent Counts<br/>Available | Occupied | Break | Offline]

    DisplayCounts --> ShowPending[Show Pending Messages Count]

    ShowPending --> EndMonitor([Monitoring Complete])
```

## Final Summary Report Flow

```mermaid
flowchart TD
    StartSummary([Show Final Summary]) --> AgentReport[📋 Generate Agent Status Report]

    AgentReport --> LoopAgentReport[Loop Through Agents 1-10]

    LoopAgentReport --> GetAgentInfo[Get Agent Data & Message Count<br/>- Status<br/>- Available/Max Scope<br/>- Message Queue Length]

    GetAgentInfo --> DisplayAgentLine[Display Agent Line<br/>Agent X: STATUS | Scope: X/Y | Messages: Z]

    DisplayAgentLine --> CheckMoreAgents{More Agents?}

    CheckMoreAgents -->|Yes| LoopAgentReport
    CheckMoreAgents -->|No| ConvMappings[Show Conversation Mappings]

    ConvMappings --> GetConvKeys[Get conversation:* keys from Redis]

    GetConvKeys --> LoopConvs[Loop Through Conversations]

    LoopConvs --> ShowMapping[Display Mapping<br/>conversationId → Agent X]

    ShowMapping --> CheckMoreConvs{More Conversations?}

    CheckMoreConvs -->|Yes| LoopConvs
    CheckMoreConvs -->|No| CheckPendingFinal[Check Final Pending Count]

    CheckPendingFinal -->|Has Pending| ShowPendingFinal[Show Pending Messages Count]
    CheckPendingFinal -->|No Pending| EndSummary([Summary Complete])
    ShowPendingFinal --> EndSummary
```

## Reflection-Based Method Testing

```mermaid
flowchart TD
    StartReflection([Use Reflection for Testing]) --> CreateReflection[Create ReflectionClass<br/>for KafkaConsumerService]

    CreateReflection --> GetValidateMethod[Get validateRequiredFields Method<br/>setAccessible(true)]

    GetValidateMethod --> InvokeValidate[Invoke Validation Method<br/>with test message]

    InvokeValidate --> GetConvMethod[Get handleConversationTypeLogic Method<br/>setAccessible(true)]

    GetConvMethod --> InvokeConv[Invoke Conversation Method<br/>returns agentId]

    InvokeConv --> GetProcessMethod[Get processValidatedMessage Method<br/>setAccessible(true)]

    GetProcessMethod --> InvokeProcess[Invoke Process Method<br/>with message and agentId]

    InvokeProcess --> VerifyResult[Verify Results in Redis<br/>- Conversation mapping<br/>- Agent assignment<br/>- Message storage]

    VerifyResult --> EndReflection([Reflection Testing Complete])
```

## Error Handling in Testing

```mermaid
flowchart TD
    subgraph "Error Scenarios"
        E1[Message Validation Failed<br/>❌ Log validation error]
        E2[Reflection Method Error<br/>❌ Log exception message]
        E3[Redis Connection Error<br/>❌ Log Redis error]
        E4[Agent Assignment Failed<br/>⚠️ Show queued status]
    end

    subgraph "Error Actions"
        A1[Continue to Next Test]
        A2[Display Error Message]
        A3[Skip Current Scenario]
        A4[Show Alternative Status]
    end

    E1 --> A2
    E1 --> A1
    E2 --> A2
    E2 --> A3
    E3 --> A2
    E3 --> A3
    E4 --> A4
    E4 --> A1
```

## Testing Data Flow

```mermaid
sequenceDiagram
    participant CMD as ComprehensiveAgentTest
    participant KCS as KafkaConsumerService
    participant Redis as Redis Storage
    participant Console as Console Output

    CMD->>CMD: cleanupTestData()
    CMD->>Redis: Delete test keys
    Redis-->>CMD: Cleanup complete

    loop For Each Test Scenario
        CMD->>Console: Display scenario info
        CMD->>KCS: Create service instance
        CMD->>KCS: validateRequiredFields() via reflection
        KCS-->>CMD: Validation result

        alt Message Valid
            CMD->>KCS: handleConversationTypeLogic() via reflection
            KCS->>Redis: Check/create conversation mapping
            Redis-->>KCS: Agent ID or -1
            KCS-->>CMD: Agent ID

            CMD->>KCS: processValidatedMessage() via reflection
            KCS->>Redis: Update agent data
            KCS->>Redis: Store message
            Redis-->>KCS: Storage complete
            KCS-->>CMD: Process complete

            CMD->>Redis: Verify assignment
            Redis-->>CMD: Assignment data
            CMD->>Console: Display results
        else Message Invalid
            CMD->>Console: Display error
        end

        CMD->>CMD: showSystemState()
        CMD->>Redis: Get all agent statuses
        Redis-->>CMD: Agent data
        CMD->>Console: Display system state
    end

    CMD->>CMD: Test existing conversation
    CMD->>CMD: showFinalSummary()
    CMD->>Console: Display final report
```

## Key Testing Objectives

### Primary Goals

1. **Message Validation Testing** - Verify that the KafkaConsumerService correctly validates message structure and required fields
2. **Agent Assignment Logic** - Test the agent selection algorithm with different message sources and weights
3. **Conversation Handling** - Verify new vs existing conversation logic
4. **Redis Operations** - Ensure proper storage and retrieval of agent data, conversations, and messages
5. **System State Monitoring** - Track agent availability and workload distribution
6. **Error Handling** - Test system behavior under various error conditions

### Test Coverage

- **Multiple Message Sources**: WhatsApp, Email, Facebook, Instagram, Website
- **Different Message Types**: New conversations and existing conversations
- **Agent State Transitions**: Available → Occupied, scope management
- **Queue Operations**: Message queuing when no agents available
- **Data Persistence**: Conversation mappings and agent message storage

### Output Analysis

The test provides comprehensive reporting including:
- Real-time agent assignment results
- System state after each test
- Agent workload distribution
- Conversation to agent mappings
- Pending message counts
- Final system summary

This testing framework ensures the reliability and correctness of the message processing and agent assignment system in a controlled environment.
