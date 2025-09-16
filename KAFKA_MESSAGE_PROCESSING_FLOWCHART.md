# Kafka Message Processing System Flow Chart

## Overall System Architecture

```mermaid
graph TB
    subgraph KafkaTopics [Kafka Topics]
        KT1[inbound_high Topic]
        KT2[inbound_low Topic]
    end

    subgraph ConsumerCommands [Consumer Commands]
        CHC[ConsumeHighPriorityMessages]
        CLC[ConsumeLowPriorityMessages]
        PPM[ProcessPendingMessages]
    end

    subgraph CoreService [Core Service]
        KCS[KafkaConsumerService]
    end

    subgraph RedisStorage [Redis Storage]
        R1[Agent Data]
        R2[Conversation Mapping]
        R3[Agent Messages]
        R4[Priority Queues]
    end

    subgraph ExternalServices [External Services]
        AE[Agent Endpoint]
    end

    KT1 --> CHC
    KT2 --> CLC
    CHC --> KCS
    CLC --> KCS
    PPM --> KCS
    KCS --> R1
    KCS --> R2
    KCS --> R3
    KCS --> R4
    KCS --> AE
```

## Message Processing Flow

```mermaid
flowchart TD
    Start([Message Received]) --> Decode{Decode JSON}
    Decode -->|Success| Validate[Validate Fields]
    Decode -->|Failed| LogError1[Log Error]
    Validate -->|Valid| ConvType{Conversation Type}
    Validate -->|Invalid| LogError2[Log Missing Fields]
    ConvType -->|new| NewConv[New Conversation]
    ConvType -->|old| OldConv[Existing Conversation]
    ConvType -->|unknown| LogError3[Log Unknown Type]
    OldConv -->|Found| ProcessMsg[Process Message]
    OldConv -->|Not Found| LogError4[Log No Agent]
    NewConv --> ProcessMsg
    ProcessMsg --> GetHandler[Get Handler Type]
    GetHandler -->|Valid| CheckAgent{Agent Assignment}
    GetHandler -->|Invalid| LogError5[Log Unknown Source]
    CheckAgent -->|New| FindAgent[Find Agent]
    CheckAgent -->|Existing| StoreMsg[Store Message]
    FindAgent --> GetAgents[Get All Agents]
    GetAgents --> FilterAgents[Filter Agents]
    FilterAgents -->|Found| SelectAgent[Select Agent]
    FilterAgents -->|None| QueueMsg[Queue Message]
    SelectAgent --> UpdateAgent[Update Agent]
    UpdateAgent --> SaveConv[Save Mapping]
    SaveConv --> StoreMsg
    StoreMsg --> NotifyAgent[Notify Agent]
    QueueMsg --> End([End])
    NotifyAgent --> End
    LogError1 --> End
    LogError2 --> End
    LogError3 --> End
    LogError4 --> End
    LogError5 --> End
```

## Agent Selection Algorithm

```mermaid
flowchart TD
    Start([Find and Assign Agent]) --> GetAll[Get All Agents from Redis<br/>agent:* keys]

    GetAll --> Filter[Filter Feasible Agents]

    subgraph "Feasibility Criteria"
        F1[Status = 'AVAILABLE']
        F2[Has Required Skill in SKILL array]
        F3[AVAILABLE_SCOPE ≥ Message Weight]
    end

    Filter --> F1
    F1 --> F2
    F2 --> F3
    F3 --> CheckResult{Any Feasible Agents?}

    CheckResult -->|No| QueueMessage[Queue Message for Later]
    CheckResult -->|Yes| SelectLongest[Select Agent with<br/>Oldest BUSYSINCE timestamp]

    SelectLongest --> UpdateAgentData[Update Agent in Redis<br/>- AVAILABLE_SCOPE -= weight<br/>- STATUS = 'OCCUPIED' if scope ≤ 0<br/>- Add source to CONTACT_TYPE<br/>- Update BUSYSINCE to now]

    UpdateAgentData --> Return([Return Selected Agent])
    QueueMessage --> Return
```

## Message Priority System

```mermaid
flowchart LR
    subgraph "Message Sources & Priorities"
        subgraph "High Priority"
            H1[WhatsApp<br/>Weight: 1]
            H2[Facebook Messenger<br/>Weight: 1]
            H3[Instagram<br/>Weight: 1]
            H4[Website<br/>Weight: 1]
            H5[Corporate App<br/>Weight: 1]
        end

        subgraph "Medium Priority"
            M1[Facebook<br/>Weight: 1]
        end

        subgraph "Low Priority"
            L1[Email<br/>Weight: 2]
        end
    end

    subgraph "Redis Queues"
        Q1[pending_messages_high]
        Q2[pending_messages_medium]
        Q3[pending_messages_low]
    end

    H1 --> Q1
    H2 --> Q1
    H3 --> Q1
    H4 --> Q1
    H5 --> Q1
    M1 --> Q2
    L1 --> Q3
```

## Pending Messages Processing Flow

```mermaid
flowchart TD
    Start([Process Pending Messages]) --> Count[Count Messages]
    Count -->|0| Exit([Exit])
    Count -->|N| ProcessHigh[Process High Priority]
    ProcessHigh --> CheckHigh{Any Processed}
    CheckHigh -->|No| WarnHigh[No Agents Available]
    CheckHigh -->|Yes| ProcessMedium[Process Medium Priority]
    ProcessMedium --> CheckMedium{Any Processed}
    CheckMedium -->|No| WarnMedium[No Agents Available]
    CheckMedium -->|Yes| ProcessLow[Process Low Priority]
    ProcessLow --> Summary[Show Summary]
    WarnHigh --> Summary
    WarnMedium --> Summary
    Summary --> ShowRemaining{Messages Remaining}
    ShowRemaining -->|Yes| DisplayRemaining[Display Details]
    ShowRemaining -->|No| Complete([Complete])
    DisplayRemaining --> Complete
```

## Individual Queue Processing Flow


```mermaid
flowchart TD
    StartQueue([Process Specific Queue]) --> InitLoop[Initialize Loop Counter<br/>maxAttempts = queue length]

    InitLoop --> CheckLoop{Queue has messages<br/>AND maxAttempts > 0?}
    CheckLoop -->|No| EndQueue([Queue Processing Complete])

    CheckLoop -->|Yes| ScanMessages[Scan All Messages in Queue<br/>for Agent-Message Match]

    ScanMessages --> LoopMessages[For each message index 0 to N]
    LoopMessages --> GetMessage[Get message at index]
    GetMessage --> ValidMessage{Valid JSON<br/>Message?}

    ValidMessage -->|No| RemoveInvalid[Remove Invalid Message<br/>Continue to Next]
    ValidMessage -->|Yes| GetSource[Extract Source & Calculate<br/>Message Weight]

    GetSource --> ValidSource{Valid Source<br/>Type?}
    ValidSource -->|No| RemoveInvalidSource[Log Error & Remove<br/>Continue to Next]
    ValidSource -->|Yes| CheckAgents[Check if Any Agent<br/>Can Handle This Message]

    CheckAgents -->|No Agents| NextMessage[Continue to Next Message<br/>in Queue]
    CheckAgents -->|Agent Available| ProcessMessage[Remove Message from Queue<br/>& Process It]

    ProcessMessage --> AssignAgent[Find & Assign Agent<br/>via KafkaConsumerService]
    AssignAgent --> UpdateMapping[Update Conversation Mapping<br/>conversation:ID → agentId]
    UpdateMapping --> StoreForAgent[Store Message for Agent<br/>agent:ID:messages]
    StoreForAgent --> LogSuccess[Log Success with Wait Time]
    LogSuccess --> IncrementProcessed[Increment Processed Count<br/>& Return TRUE]

    NextMessage --> MoreMessages{More Messages<br/>in Queue?}
    MoreMessages -->|Yes| LoopMessages
    MoreMessages -->|No| NoMatches[Return FALSE<br/>No processable messages]

    RemoveInvalid --> NextMessage
    RemoveInvalidSource --> NextMessage

    IncrementProcessed --> DecrementAttempts[Decrement maxAttempts<br/>Continue Loop]
    NoMatches --> EndQueue

    DecrementAttempts --> CheckLoop
```

## Agent Feasibility Check Flow

```mermaid
flowchart TD
    StartCheck([Check if Any Agent Can Handle]) --> CreateService[Create KafkaConsumerService<br/>with Reflection]

    CreateService --> GetAllAgents[Call getAllAgents Method<br/>via Reflection]
    GetAllAgents --> FilterAgents[Call filterFeasibleAgents<br/>with source & weight]

    FilterAgents --> CheckCount{Count of<br/>Feasible Agents > 0?}
    CheckCount -->|Yes| ReturnTrue[Return TRUE<br/>Message can be processed]
    CheckCount -->|No| ReturnFalse[Return FALSE<br/>No available agents]

    subgraph "Feasibility Criteria (in KafkaConsumerService)"
        FC1[Agent STATUS = 'AVAILABLE']
        FC2[Agent has required SKILL]
        FC3[Agent AVAILABLE_SCOPE ≥ weight]
    end

    FilterAgents -.-> FC1
    FC1 -.-> FC2
    FC2 -.-> FC3
```

## Message Processing Sequence

```mermaid
graph LR
    A[ProcessPendingMessages] --> B[Get Queue Length]
    B --> C[Scan Messages]
    C --> D[Check Agent Availability]
    D --> E[Process or Skip]
    E --> F[Update Counters]
    F --> G[Continue or Exit]
```

## Redis Data Structure

```mermaid
graph TD
    subgraph RedisKeys [Redis Keys]
        subgraph AgentData [Agent Data]
            A1[agent:ID - Hash with status, skills, scope]
        end
        subgraph ConversationMapping [Conversation Mapping]
            C1[conversation:ID - String with agentId]
        end
        subgraph AgentMessages [Agent Messages]
            M1[agent:ID:messages - List of JSON]
        end
        subgraph PriorityQueues [Priority Queues]
            Q1[pending_messages_high]
            Q2[pending_messages_medium]
            Q3[pending_messages_low]
        end
    end
```

## Error Handling & Logging

```mermaid
flowchart TD
    subgraph "Error Scenarios"
        E1[JSON Decode Failed]
        E2[Missing Required Fields]
        E3[Unknown Conversation Type]
        E4[No Agent for Existing Conversation]
        E5[Unknown Source Type]
        E6[No Available Agents]
        E7[Agent Endpoint Notification Failed]
    end

    subgraph "Actions"
        A1[Log Error & Exit Processing]
        A2[Queue Message for Later]
        A3[Log Warning & Continue]
    end

    E1 --> A1
    E2 --> A1
    E3 --> A1
    E4 --> A1
    E5 --> A1
    E6 --> A2
    E7 --> A3
```

## System Components Overview

### Key Files and Their Responsibilities

1. **ConsumeHighPriorityMessages.php** - Command to consume high priority Kafka messages
2. **ConsumeLowPriorityMessages.php** - Command to consume low priority Kafka messages
3. **ProcessPendingMessages.php** - Command to process queued messages when agents become available
4. **KafkaConsumerService.php** - Core service handling message processing, agent assignment, and Redis operations
5. **HandlerType.php** - Enum defining message sources and their weights
6. **MessagePriority.php** - Enum defining priority levels and queue mappings

### Processing Logic Summary

1. **Message Reception**: Kafka consumers receive messages from `inbound_high` and `inbound_low` topics
2. **Validation**: Messages are validated for required fields and format
3. **Conversation Handling**: System differentiates between new and existing conversations
4. **Agent Assignment**: For new conversations, system finds available agents based on skills and capacity
5. **Message Storage**: Messages are stored in agent-specific Redis lists
6. **Notification**: Agent endpoints are notified via HTTP POST
7. **Queue Management**: When no agents are available, messages are queued by priority
8. **Pending Processing**: Scheduled command processes queued messages when agents become available

### Redis Data Flow

- **Agent Data**: Stored as hashes with availability, skills, and workload information
- **Conversation Mapping**: Links conversation IDs to assigned agent IDs
- **Message Storage**: Agent-specific message lists for processing
- **Priority Queues**: Separate queues for different priority levels

This system ensures efficient message routing, load balancing, and priority-based processing in a scalable customer service environment.
