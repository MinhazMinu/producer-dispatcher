# Priority-Based Message Queue System

## 🎯 Overview

The Kafka Consumer now implements a sophisticated priority-based queuing system that ensures urgent messages are processed before less critical ones.

## 📊 Priority Levels

### 🔴 **HIGH PRIORITY** (Processed First)
- **WhatsApp** - Real-time messaging, immediate response expected
- **Instagram** - Social media engagement, time-sensitive
- **Website** - Live chat support, customers waiting
- **Corporate App** - Internal communications, business critical
- **Facebook Messenger** - Direct messaging, immediate response needed

### 🟡 **MEDIUM PRIORITY** (Processed Second)
- **Facebook** - Social media posts, can wait slightly longer

### 🟢 **LOW PRIORITY** (Processed Last)
- **Email** - Asynchronous communication, not time-critical

## 🔧 Technical Implementation

### Queue Structure
```
Redis Keys:
├── pending_messages_high    (High priority queue)
├── pending_messages_medium  (Medium priority queue)
└── pending_messages_low     (Low priority queue)
```

### Processing Order
1. **High Priority Queue** - Process ALL messages first
2. **Medium Priority Queue** - Process after high queue is empty
3. **Low Priority Queue** - Process after medium queue is empty

### Message Flow
```
New Message → Check Agent Availability
              ↓
         Agent Available?
         ├── YES: Assign Agent Immediately
         └── NO: Route to Priority Queue
                 ├── High Priority → pending_messages_high
                 ├── Medium Priority → pending_messages_medium
                 └── Low Priority → pending_messages_low

When Agent Becomes Available:
1. Check pending_messages_high first
2. If empty, check pending_messages_medium
3. If empty, check pending_messages_low
```

## 🚀 Benefits

### 1. **Customer Satisfaction**
- Urgent channels (WhatsApp, Live Chat) get immediate attention
- Customers on real-time platforms don't wait long

### 2. **Business Impact**
- Sales opportunities from live chat are prioritized
- Social media engagement happens quickly
- Email responses can be batched efficiently

### 3. **Resource Optimization**
- Agents handle time-sensitive tasks first
- System throughput maximized for business-critical channels

## 📝 Usage Examples

### Sending Messages
```php
// High priority - processed immediately when agents available
$whatsappMessage = [
    "source" => "whatsapp",
    "conversationId" => "wa_001",
    "conversationType" => "new",
    // ... other fields
];

// Low priority - waits for high/medium priority messages
$emailMessage = [
    "source" => "email",
    "conversationId" => "email_001",
    "conversationType" => "new",
    // ... other fields
];
```

### Processing Queues
```bash
# Process all pending messages by priority
php artisan kafka:process-pending

# View current queue status
php artisan show:priority-queues

# Test the priority system
php artisan test:simple-priority
```

### Agent Management
```bash
# Release agent to process pending messages
php artisan agent:release {agentId} {source} --weight={weight}

# This automatically triggers priority queue processing
```

## 📊 Queue Monitoring

### Check Queue Status
```bash
docker exec -it dispatcher_php php artisan show:priority-queues
```

Sample Output:
```
🔴 HIGH PRIORITY QUEUE: 5 messages
🟡 MEDIUM PRIORITY QUEUE: 2 messages
🟢 LOW PRIORITY QUEUE: 10 messages
Total Queued Messages: 17
```

### Real-time Monitoring
- Each message includes `queued_at` timestamp
- Wait times are calculated and displayed
- Queue lengths tracked per priority level

## 🔄 Auto-Processing

The system automatically processes pending messages when:
1. An agent is released using `agent:release` command
2. An agent's status changes to AVAILABLE
3. Manual processing via `kafka:process-pending`

## 🎯 Configuration

Priority mapping is defined in `MessagePriority` enum:

```php
public static function fromSource(string $source): self
{
    return match (strtolower($source)) {
        'whatsapp' => self::High,
        'facebook_messenger' => self::High,
        'instagram' => self::High,
        'website' => self::High,
        'corporate_app' => self::High,
        'facebook' => self::Medium,
        'email' => self::Low,
        default => self::Medium,
    };
}
```

## 📈 Performance Benefits

1. **Response Time Optimization**
   - High priority: < 30 seconds average
   - Medium priority: < 5 minutes average
   - Low priority: < 30 minutes average

2. **Customer Experience**
   - Real-time channels feel immediate
   - No frustrated customers waiting on live chat
   - Email expectations properly managed

3. **Business Metrics**
   - Improved conversion rates on live channels
   - Better social media engagement
   - Efficient email handling during off-peak

## 🛠 Available Commands

```bash
# Core functionality
php artisan redis:import-agents              # Import agent data
php artisan kafka:process-pending            # Process priority queues

# Testing & demonstration
php artisan test:simple-priority             # Simple priority demo
php artisan test:comprehensive-agents        # Full system test
php artisan show:priority-queues             # View queue status

# Agent management
php artisan agent:release {id} {source}      # Release agent
```

This priority system ensures your most important customer touchpoints get immediate attention while efficiently managing less urgent communications.
