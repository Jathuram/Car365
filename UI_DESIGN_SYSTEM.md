# CeylonDrive — Enterprise UI Design System

## 1. Colour Palette (Zero Yellow / Gold / Amber / Orange)
| Token | Hex | Usage |
|-------|-----|-------|
| Primary Charcoal | `#181D23` | Primary buttons, active navigation items, first KPI card, primary text |
| Secondary Charcoal | `#343D48` | Button hover states, secondary headings, neutral emphasis |
| Application Background | `#F4F5F7` | Main viewport canvas |
| Sidebar / Header / Card | `#FFFFFF` | Clean white enterprise surfaces |
| Border Colour | `#E5E7EB` | Hairline dividers, card & table borders |
| Hover Background | `#F1F3F5` | Table rows, inactive sidebar hover, dropdown hover |
| Secondary Text | `#475467` | Table headers, sidebar inactive labels, descriptions |
| Muted Text | `#667085` | Subtitles, timestamps, metadata |
| Disabled | `#9CA3AF` | Disabled controls, placeholder icons |
| Info Blue | `#2563EB` | Confirmed, reserved, ready for pickup, in-progress states |
| Success Green | `#059669` | Available, completed, paid, verified, approved states |
| Danger Red | `#DC2626` | Overdue, rejected, reversed, danger actions & validation |

## 2. Typography
- **Font Family**: `Inter`, system-ui fallback
- **Page Heading**: 26–28px, weight 650–700
- **Section Heading**: 16–18px, weight 600
- **Card Heading**: 14–16px, weight 600
- **Body / Table / Input**: 13–14px
- **Sidebar Nav / Labels**: 13px, weight 500
- **Secondary Info**: 12px
- **KPI Values**: 26–30px, weight 700, `tabular-nums`

## 3. Layout Specifications
- **Desktop Sidebar**: `250px` wide (white `#FFFFFF`, hairline right border, independently scrollable, collapsible groups)
- **Collapsed Sidebar**: `72px` wide
- **Top Navigation**: `64px` high (white `#FFFFFF`, global search, branch indicator, date, notifications, profile menu, `+ New Booking`)
- **Main Content Padding**: `24px` (`16px` mobile)
- **Card Radius**: `10px` | **Button Radius**: `7px` | **Nav Item Radius**: `8px`
- **Button Height**: `36px` | **Input Height**: `38px` | **Table Row Height**: `44–48px`

## 4. Semantic Status Labels
- **Available / Completed / Paid / Verified / Approved**: Soft green (`#ECFDF5` / `#059669`)
- **Confirmed / Reserved / Ready for Pickup / In Progress / Held**: Soft blue (`#EFF6FF` / `#2563EB`)
- **Active Rental**: Solid charcoal (`#181D23` / `#FFFFFF`)
- **Overdue / Rejected / Reversed / Restricted**: Soft red (`#FEF2F2` / `#DC2626`)
- **Pending / Maintenance / Inactive / Cancelled**: Neutral grey (`#F3F4F6` / `#343D48` or `#475467`)
