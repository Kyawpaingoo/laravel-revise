---
paths:
    - 'app/Notifications/**'
---

# Notifications

## Email notifications are queued and event-driven

Customer emails (order placed, order status changed, welcome) are Notifications implementing `ShouldQueue`, using Markdown mail templates, and sent from listeners of domain events (OrderPaid, OrderStatusChanged). The order confirmation email is sent only once the 2C2P payment is confirmed, never when the order is first placed, not from controllers.
