# Kafka Message Processing System Flow Chart

## Overall System Architecture

```mermaid
graph TB
    subgraph "Kafka Topics"
        KT1[inbound_high Topic]
        KT2[inbound_low Topic]
    end

    subgraph "Consumer Commands"
        CHC[ConsumeHighPriorityMessages<br/>kafka:consume-high]
        CLC[ConsumeLowPriorityMessages<br/>kafka:consume-low]
        PPM[ProcessPendingMessages<br/>kafka:process-pending]
    end

    subgraph "Core Service"
        KCS[KafkaConsumerService]
    end

    subgraph "Redis Storage"
        R1[Agent Data<br/>agent:*]
        R2[Conversation Mapping<br/>conversation:*]
        R3[Agent Messages<br/>agent:*:messages]
        R4[Priority Queues<br/>pending_messages_*]
    end

    subgraph "External Services"
        AE[Agent Endpoint<br/>HTTP Notification]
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
    Start([Message Received from Kafka]) --> Decode{Decode JSON Message}

    Decode -->|Success| Validate[Validate Required Fields<br/>- source<br/>- conversationId<br/>- conversationType<br/>- traceId<br/>- sender<br/>- timestamp]
    Decode -->|Failed| LogError1[Log Error & Exit]

    Validate -->|Valid| ConvType{Conversation Type?}
    Validate -->|Invalid| LogError2[Log Missing Fields & Exit]

    ConvType -->|new| NewConv[Handle New Conversation<br/>Set agentId = -1]
    ConvType -->|old| OldConv[Handle Existing Conversation<br/>Get agentId from Redis]
    ConvType -->|unknown| LogError3[Log Unknown Type & Exit]

    OldConv -->|Found| ProcessMsg[Process Validated Message]
    OldConv -->|Not Found| LogError4[Log No Agent Found & Exit]
    NewConv --> ProcessMsg

    ProcessMsg --> GetHandler[Get HandlerType from Source<br/>Calculate Message Weight]
    GetHandler -->|Valid Handler| CheckAgent{Agent Assignment Needed?}
    GetHandler -->|Invalid Handler| LogError5[Log Unknown Source & Exit]

    CheckAgent -->|New Conversation| FindAgent[Find and Assign Agent]
    CheckAgent -->|Existing Conversation| StoreMsg[Store Message for Agent]

    FindAgent --> GetAgents[Get All Agents from Redis]
    GetAgents --> FilterAgents[Filter Feasible Agents<br/>- Status = AVAILABLE<br/>- Has required skill<br/>- Has enough scope]

    FilterAgents -->|Agents Found| SelectAgent[Select Agent with<br/>Longest Free Time]
    FilterAgents -->|No Agents| QueueMsg[Queue Message by Priority<br/>High/Medium/Low]

    SelectAgent --> UpdateAgent[Update Agent Data<br/>- Reduce available scope<br/>- Update status if needed<br/>- Update contact types<br/>- Set BUSYSINCE]
    UpdateAgent --> SaveConv[Save Conversation Mapping<br/>conversation:ID → agentId]
    SaveConv --> StoreMsg

    StoreMsg --> NotifyAgent[Notify Agent Endpoint<br/>HTTP POST]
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
        F1[Status = AVAILABLE]
        F2[Has Required Skill in SKILL array]
        F3[AVAILABLE_SCOPE ≥ Message Weight]
    end

    Filter --> F1
    F1 --> F2
    F2 --> F3
    F3 --> CheckResult{Any Feasible Agents?}

    CheckResult -->|No| QueueMessage[Queue Message for Later]
    CheckResult -->|Yes| SelectLongest[Select Agent with<br/>Oldest BUSYSINCE timestamp]

    SelectLongest --> UpdateAgentData[Update Agent in Redis<br/>- AVAILABLE_SCOPE -= weight<br/>- STATUS = OCCUPIED if scope ≤ 0<br/>- Add source to CONTACT_TYPE<br/>- Update BUSYSINCE to now]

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
    Start([Process Pending Messages Command]) --> Count[Count Total Pending Messages<br/>Across All Priority Queues]

    Count -->|0 messages| Exit([Exit - No Messages])
    Count -->|N messages| ProcessHigh[Process High Priority Queue<br/>pending_messages_high]

    ProcessHigh --> CheckHighResult{Any Messages<br/>Processed?}
    CheckHighResult -->|No| WarnHigh[Warn: No Agents Available<br/>Skip Lower Priorities & Exit]
    CheckHighResult -->|Yes| ProcessMedium[Process Medium Priority Queue<br/>pending_messages_medium]

    ProcessMedium --> CheckMediumResult{Any Messages<br/>Processed?}
    CheckMediumResult -->|No| WarnMedium[Warn: No Agents Available<br/>Skip Low Priority & Exit]
    CheckMediumResult -->|Yes| ProcessLow[Process Low Priority Queue<br/>pending_messages_low]

    ProcessLow --> Summary[Show Processing Summary<br/>- Total Processed<br/>- Remaining Messages]
    WarnHigh --> Summary
    WarnMedium --> Summary

    Summary --> ShowRemaining{Any Messages<br/>Remaining?}
    ShowRemaining -->|Yes| DisplayRemaining[Display Remaining Messages<br/>by Priority with Wait Times]
    ShowRemaining -->|No| Complete([Processing Complete])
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

    subgraph "Feasibility Criteria in KafkaConsumerService"
        FC1[Agent STATUS = AVAILABLE]
        FC2[Agent has required SKILL]
        FC3[Agent AVAILABLE_SCOPE ≥ weight]
    end

    FilterAgents --> FC1
    FC1 --> FC2
    FC2 --> FC3
```

## Message Processing Sequence for Each Queue

```mermaid
sequenceDiagram
    participant PPM as ProcessPendingMessages
    participant Redis as Redis Queue
    participant KCS as KafkaConsumerService
    participant Agent as Agent System

    Note over PPM: For each priority queue High to Medium to Low

    PPM->>Redis: Get queue length

    Note over PPM: If queue has messages
    PPM->>PPM: Initialize maxAttempts equals queue length

    loop While queue has messages AND maxAttempts greater than 0
        PPM->>PPM: Scan messages for agent match

        loop For each message in queue index 0 to N
            PPM->>Redis: Get message at index
            PPM->>PPM: Validate JSON and extract source

            Note over PPM: If valid message with known source
            PPM->>KCS: canAnyAgentHandle source and weight
            KCS->>Redis: Get all agents
            KCS->>KCS: Filter feasible agents
            KCS-->>PPM: Return availability status

            Note over PPM: If agent available
            PPM->>Redis: Remove message from queue
            PPM->>KCS: findAndAssignAgent
            KCS->>Redis: Update agent data
            KCS->>Redis: Store message for agent
            KCS->>Agent: Notify via HTTP
            PPM->>PPM: Increment processed count
            break Message processed successfully

            Note over PPM: Otherwise continue to next message
        end

        Note over PPM: If no message could be processed
        break No agents available for any message

        PPM->>PPM: Decrement maxAttempts
    end

    Note over PPM: If no messages processed from this queue
    Note over PPM: Skip lower priority queues
```

## Redis Data Structure

```mermaid
graph TD
    subgraph "Redis Keys Structure"
        subgraph "Agent Data"
            A1[agent agentId Hash containing AGENT_ID STATUS SKILL AVAILABLE_SCOPE CONTACT_TYPE BUSYSINCE]
        end

        subgraph "Conversation Mapping"
            C1[conversation conversationId String agentId]
        end

        subgraph "Agent Messages"
            M1[agent agentId messages List of JSON messages]
        end

        subgraph "Priority Queues"
            Q1[pending_messages_high List of JSON messages]
            Q2[pending_messages_medium List of JSON messages]
            Q3[pending_messages_low List of JSON messages]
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
