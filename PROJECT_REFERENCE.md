# 🎰 XPLAY — Virtuals (Tab-Based Casino Gaming System)
## Master Project Reference & Architecture Specification

> **Document Status:** Live Reference Document  
> **Last Updated:** November 2026  
> **Source Base:** Forked & adapted from `gamemgt` (Physical Table Management System)  
> **Target System:** `xplay` (Virtuals / ETG Tab-Based Casino Configuration & Resulting Engine)

---

## 📌 1. Project Overview & Background

### 1.1 The Genesis: From `gamemgt` to `xplay`
`gamemgt` was originally developed as a full-suite Casino Table Management System focused on physical gaming tables, card shoes, dealer floats, fills, credits, drop boxes, and manual ledger tracking.

`xplay` pivots this architecture into **"Virtuals"** — an **Electronic Table Game (ETG) / Tab-Based Casino Gaming System**. Instead of physical tables with chips handled at the table felt, players play on electronic touch terminals/tablets (**Tabs**), while drawing cards or spinning wheels at centralized gaming **Stations (Table IDs)**.

### 1.2 Real-World Casino Understanding: How "Virtuals" / ETGs Work
In modern land-based casinos (e.g., Macau, Las Vegas, Singapore, Goa), Tab-based ETGs solve physical constraints (table space, dealer costs, chip fraud):
1. **Central Game Station (`table_id`)**: A live or automated dealer station equipped with a smart shoe (Angel, Safeshoe) or an automated roulette wheel. A physical dealer deals real cards or a mechanical wheel spins. A hardware reader/middleware detects the drawn cards or winning number.
2. **Station Middleware**: Intercepts hardware signals (optical card readers, wheel sensors) and emits standard payload events to the central backend.
3. **Virtual Tabs (`tab_id`)**: Player-facing tablets positioned throughout the casino floor or pit arena. Multiple tabs are tied to one central station. Players place digital bets on their screen using their loaded digital chips.
4. **Cage-Centric Financial Flow**: Players do **not** transact cash or chips at the game station. All financial interactions happen at the **Cashier (Casino Cage)**:
   - Cashier deposits funds onto a Tab (`BUYIN`). The session is initialized with `otp = NULL`.
   - Tab is unlocked and immediately ready for play.
   - When the player locks the tab for the first time (Break Mode), a prompt appears on the tab screen prompting the player to set their own user-desired session OTP (passcode/PIN).
   - Until the player generates this OTP, the OTP column remains strictly `NULL`.
   - Once set, the player-chosen OTP protects the tab across breaks until the session is submitted back to the cage for settlement (`CASHOUT`), at which point the session completes and OTP resets to `NULL`.
   - Cashier can also unlock remotely if a player forgets their chosen OTP.
5. **Real-time Resulting Engine**: When station middleware announces the cards or wheel outcome, the server computes game logic, calculates winning positions according to configured payout rules, evaluates all active tab bets, credits tab balances, and streams the results in sub-second time.

---

## 🎮 2. Games in Scope

| Game Name | Code | Current Status | Station Input | Result Calculation |
|---|---|---|---|---|
| **Baccarat** | `BAC` | Active (Configured + History API/UI) | Player cards (2-3), Banker cards (2-3) | Natural wins, tableau 3rd card rules, Player/Banker/Tie, Pairs, Lucky 6 |
| **Andar Bahar** | `AB` | Active (Configured + History API/UI) | Joker card, Andar cards array, Bahar cards array | First matching card on Andar or Bahar; 1st shot, Super Andar/Bahar |
| **Roulette** | `ROL` / `ROU` | Active (Implemented + 156-Pos Engine & Modal) | Winning number (0–36) | Straight up, Splits, Streets, Corners, Six-line, Dozens, Columns, Red/Black, Odd/Even, High/Low, Call Bets |

### 2.1 Decommissioned Legacy Games (Removed from `gamemgt`)
The following legacy games from `gamemgt` were **out of scope** and have been pruned from models, migrations, seeders, views, and controllers:
- ❌ Dragon Tiger (`DT`)
- ❌ 3 Card Poker (`3CP`)
- ❌ Blackjack (`BJ`)
- ❌ Mini Flush (`MF`)
- ❌ Casino War (`CW`)

---

## 🏛️ 3. Core Architecture & System Modules

```mermaid
flowchart TD
    subgraph CasinoFloor["Casino Floor & Hardware"]
        Station["Central Station (Table ID)<br/>Physical Shoe / Roulette Wheel"] -->|Drawn Cards / Winning Number| Middleware["Station Middleware"]
        Tabs["Player Tabs (Tablets)<br/>Tab #1 .. Tab #N"]
    end

    subgraph MessagingLayer["High-Speed Messaging"]
        Middleware -->|Raw Station Events| Kafka["Apache Kafka Message Bus"]
        Kafka -->|Events| BackendEngine["XPlay Backend Engine (Laravel 12)"]
        BackendEngine -->|Game Outcomes & Tab Commands| Kafka
        Kafka -->|Outcomes / Status| Tabs
    end

    subgraph CashierPortal["Cashier / Cage Portal"]
        Cashier["Cashier / Cage Officer"] -->|1. Enable/Disable Tab<br/>2. Add Chips (Buyin)<br/>3. Lock / Unlock Tab (Override)<br/>4. Cashout Settlement| BackendEngine
    end

    subgraph Persistence["Storage & Fast Recovery"]
        BackendEngine --> DB[(MySQL / MariaDB)]
        BackendEngine --> TabStatus[("Tab Current Status Table<br/>(tab_current_status)")]
        BackendEngine --> Ledger[("Cage Ledger<br/>(BUYIN & CASHOUT only)")]
        BackendEngine --> History[("Game History & Round Results")]
    end
```

---

## 🔑 4. Feature Specifications

### 4.1 Tab Management & Cashier Configuration Portal
Replaces the old physical `Game Table Management` module.

- **Tab Entity (`tabs` via [`Tab`](file:///C:/xampp/htdocs/xplay/app/Models/Tab.php))**:
  - `id` / `tab_number` (sequential terminal ID, e.g. `1` .. `44`)
  - `table_name` (terminal label, e.g., `Amatic-1`, `Apex-13`, `VIP-40`)
  - `game_config_id` (primary [`GameConfig`](file:///C:/xampp/htdocs/xplay/app/Models/GameConfig.php)) & `tab_game_configs` pivot (multi-game config assignments)
  - `status` (`1` = Enabled, `0` = Disabled)
  - `lock_status` (`unlocked`, `locked`, `break`) & `locked_at` / `locked_by`
  - `connection_status` (`online`, `offline`, `disconnected`) & `last_seen_at`
  - `ip_address` / `active_mac` (unique active MAC enforcement across active tabs)
  - `denomination` (`decimal(10,4)`) & `felt_color`
- **Cashier & Admin Actions**:
  - **Enable / Disable Tab**: Admin/Cashier can take tab out of service or restore it (`POST /tabs/{tab}/deactivate`, `POST /tabs/{tab}/restore`, or inline in Tab Edit).
  - **Lock / Unlock Tab**: Remotely lock tab or override player OTP if player forgets PIN.
  - **Bulk Provisioning**: Create multiple sequential tabs with one shared config via `/tabs/bulk-create` or `POST /api/v1/tabs/bulk`, with duplicate MAC validation and alert reporting.
  - **Add Chips (BUYIN)**: Cashier receives cash at cage, inputs amount, system credits tab session (`current_otp` remains `null` until player sets it on first lock).
  - **CASHOUT**: Cashier ends session, redeems balance in cash to player, tab balance resets to zero, session closes and OTP resets to `null`.
  - **Tab Configuration Settings**: Game limits, payout rules, and device telemetry exposed via `GET /api/v1/tabs/{id}/configuration`.

### 4.2 Station Middleware & Outcome Calculation Engine
- **Station (`table_id`)**: The physical station where cards are dealt or the roulette wheel spins.
- **Middleware & Terminal Endpoints**:
  - `POST /api/v1/station/{tableId}/roulette/result` ([`StationResultController::receiveRouletteResult`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/StationResultController.php)): Station pushes drawn Roulette pocket (`0–36`), settles active tab bets via [`RouletteEngine`](file:///C:/xampp/htdocs/xplay/app/Services/RouletteEngine.php), credits `tab_statuses`, and saves history.
  - `POST /api/v1/roulette/settle` ([`StationResultController::settle`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/StationResultController.php)): Direct round settlement endpoint.
  - `POST /api/v1/tabs/{id}/bet` ([`StationResultController::placeBet`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/StationResultController.php)): Validates balance and lock state for tab bets.
  - `POST /api/v1/tabs/{id}/win`, `POST /api/v1/tabs/{id}/loss`, `POST /api/v1/tabs/{id?}/game-result` ([`TabApiController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/TabApiController.php)): Atomic balance updates via [`TabBalanceService`](file:///C:/xampp/htdocs/xplay/app/Services/TabBalanceService.php).
  - `POST /api/v1/history/{game}` ([`GameHistoryController::store`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameHistoryController.php)): Records round history for `baccarat`, `andarbahar`, and `roulette`.
  - **Payload Example (Baccarat History/Round)**:
    ```json
    {
      "table_id": 1,
      "game_no": "BAC-8801",
      "shoe_no": 42,
      "tab_id": "1",
      "player_cards": ["Ah", "Kd"],
      "banker_cards": ["7s", "8c"],
      "winner": "banker",
      "bet_position": {"banker": 200},
      "bet_amount": 200,
      "win_amount": 390,
      "current_credit": 1190
    }
    ```
  - **Payload Example (Andar Bahar History/Round)**:
    ```json
    {
      "table_id": 2,
      "game_no": "AB-8801",
      "tab_id": "2",
      "joker_card": "9h",
      "andar_cards": ["2c", "Kh", "9d"],
      "bahar_cards": ["3s", "Jd"],
      "winner": "andar",
      "bet_position": {"andar": 100},
      "bet_amount": 100,
      "win_amount": 195,
      "current_credit": 1095
    }
    ```
  - **Payload Example (Roulette Result)**:
    ```json
    {
      "table_id": 3,
      "game_no": "ROU-120",
      "winning_number": 17
    }
    ```
- **Backend Result Calculation**:
  - Computes winning outcomes (e.g. for Roulette 17: Black, Odd, Low (1-18), 2nd Dozen, 2nd Column, Street 16-17-18, plus 156 physical inside/outside grid coordinates & call bets).
  - Evaluates all bets against configured `payout_rules`.
  - Updates each tab's credit balance atomically in `tab_statuses` + `tab_balance_logs` and persists game round history.

### 4.3 Simplified Financial Ledger (Cage Buyin & Cashout Only)
- Unlike `gamemgt` (which had FILL, CREDIT, DROP, ADJUST, TABLE FLOAT), `xplay` uses a direct Cage ledger model:
  - **BUYIN**: Chips added at Cage. `tab_balance` increases.
  - **CASHOUT**: Chips redeemed at Cage. `tab_balance` zeroes out.
- No table float sessions or float balances are tracked.
- Strict idempotency via `Idempotency-Key` header to prevent double buy-in or double cashout.

### 4.4 Session Security & Player-Generated OTP Lifecycle

> [!IMPORTANT]
> **Mechanism Update (Discarded Cage Auto-Generation):**
> Previously, the system generated an automated 6-digit OTP at the Cashier Cage during `BUYIN`. This mechanism has been **completely discarded**. Under the new architecture, the Cashier **never** creates or issues OTPs. Instead, the OTP is generated by the **player themselves** upon the **first time locking the tab** (entering Break Mode). Until the player enters their desired OTP, the OTP column in both `tab_sessions` and `tab_statuses` remains strictly `NULL`.

#### Complete Lifecycle Flow:
1. **Session Start (`BUYIN` at Cage):**
   - Player hands cash to the Cashier. Cashier inputs the buyin amount into the dashboard.
   - Cashier deposits funds onto the Tab. An active session is opened in `tab_sessions` and `tab_statuses`.
   - **`otp` is set to `NULL`** (`tab_sessions.otp = NULL` and `tab_statuses.current_otp = NULL`).
   - The Tab tablet is unlocked and ready for gameplay immediately without entering any cage passcode.
   - Heartbeat response signals:
     ```json
     {
       "otp_set": false,
       "requires_otp_prompt": true,
       "current_otp": null
     }
     ```

2. **First Lock & Player Desired OTP Prompt (Break Mode):**
   - When the player steps away from the terminal (e.g. for a restroom break, beverage, or phone call), they tap the **Lock** button on their tablet.
   - Because `current_otp` is `NULL`, the tablet displays an interactive on-screen prompt:
     > *"Please enter your desired 4-to-10 digit PIN/passcode to secure this session while you are away."*
   - The tablet submits the player-chosen PIN via `POST /api/v1/tabs/{id}/lock` with body:
     ```json
     { "otp": "1234" }
     ```
     *(Alternatively, the dedicated endpoint `POST /api/v1/tabs/{id}/set-otp` can be invoked).*
   - **Persistence:** Backend updates both `tab_sessions.otp` and `tab_statuses.current_otp`, writes the snapshot to `recovery_data.otp`, and changes `lock_status` to `'locked'`.
   - **Validation Enforcement:** If a tablet attempts to lock an active session whose OTP has not yet been configured without passing an `otp`, the backend returns HTTP 422:
     ```json
     {
       "success": false,
       "code": "OTP_REQUIRED",
       "requires_otp": true,
       "message": "A session OTP must be generated by the player upon first time locking the tab."
     }
     ```

3. **Unlocking from Break Mode:**
   - When the player returns to the tablet, they tap Unlock and enter their player-generated PIN.
   - Tablet sends `POST /api/v1/tabs/{id}/unlock` with `{"otp": "1234"}`.
   - Backend compares entered PIN with `tab_statuses.current_otp`.
     - **Match:** Tab is unlocked (`lock_status = 'unlocked'`). Player resumes play with intact credits.
     - **Mismatch:** Backend returns HTTP 403 `{"code": "INVALID_OTP", "message": "Incorrect OTP. Please enter the valid session OTP."}`.
   - **Cashier Emergency Override:** If a player forgets their PIN, the Cashier Cage can unlock remotely via the dashboard drawer modal or with `{"override": true}`.

4. **Subsequent Locks during the Session:**
   - If the player locks the tab again during the same session, they are **not** re-prompted to create a new PIN. The previously generated player OTP protects all subsequent lock cycles for that session.

5. **Session End (`CASHOUT` at Cage):**
   - When finished playing, the player returns the tablet to the Cashier Cage.
   - Cashier clicks **Cashout** in the dashboard drawer modal.
   - Cashier redeems remaining pure cash to the player.
   - The active `tab_sessions` record is marked `status = 'completed'` and `closed_at = now()`.
   - `tab_statuses.current_balance` is reset to `0.00` and `tab_statuses.current_otp` is reset to `NULL`.
   - The tab returns to `IDLE` state, completely clean for the next player.

### 4.5 Fast Recovery & Atomic Balance Engine (`tab_statuses` & `tab_balance_logs`)
In high-volume casino operations, network interruptions, Wi-Fi drops, browser crashes, or tablet battery depletion can occur. The system must not rely on replaying cage ledger transactions to discover tab state.
- **`tab_statuses` Schema ([`TabStatus`](file:///C:/xampp/htdocs/xplay/app/Models/TabStatus.php))**:
  - `tab_id` (Foreign Key / Unique Index to `tabs`)
  - `status` (`idle`, `active`, `locked`, `disabled`, `offline`), `lock_status` (`unlocked`, `locked`, `break`)
  - `current_session_id` (UUID), `current_otp` (player session PIN; `NULL` until first lock), `player_name` / `player_phone` / `player_card_id`
  - `current_balance` (`decimal(12,2)`), `balance_version` (monotonic integer incremented atomically on every balance change)
  - `last_op_type` (`BUYIN`, `CASHOUT`, `WIN`, `LOSS`, `BET`, `ADJUST`), `last_op_amount`, `last_op_prev_balance`, `last_op_new_balance`, `last_op_ref`, `last_op_notes`, `last_op_at`
  - `shift_total_in`, `shift_total_out`, `shift_total_bet`, `shift_total_win`, `last_bet_amount`, `last_win_amount`
  - `active_mac`, `connection_status`, `last_game_no`, `last_game_at`, `last_synced_at`
  - `recovery_data` (`json` snapshot including `otp`, `balance`, `game_config_id`, and `telemetry` metrics like `battery`, `is_charging`, `wifi_rssi`, `app_version`, `disconnect_reason`)
- **Immutable Audit Trail (`tab_balance_logs` via [`TabBalanceLog`](file:///C:/xampp/htdocs/xplay/app/Models/TabBalanceLog.php) & [`TabBalanceService`](file:///C:/xampp/htdocs/xplay/app/Services/TabBalanceService.php))**:
  - Records every balance transition transactionally with row-level `lockForUpdate()`, `balance_version`, `op_type`, `prev_balance`, and `new_balance`.
  - Exposed via `GET /api/v1/tabs/{id}/balance-logs` (supports `limit` and `since_version`), `GET /api/v1/tabs/{id}/status`, `POST /api/v1/tabs/{id}/restore`, and `GET|POST /api/v1/tabs/{id}/heartbeat`.

### 4.6 Game History API & Web Module
RESTful API and web UI ([`GameHistoryController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameHistoryController.php)) for storing and querying round history across **Baccarat** (`BAC`/`BACCARAT`), **Andar Bahar** (`AB`/`ANDARBAHAR`/`ANDAR_BAHAR`/`ANDAR-BAHAR`), and **Roulette** (`ROL`/`ROU`/`ROULETTE`):
- **API Endpoints (`routes/api.php`)**:
  - `POST /api/v1/history/{game}` ([`GameHistoryController::store`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameHistoryController.php#L203)): Persists a round record with flexible payload parsing (arrays, stringified JSON, or comma-separated cards; `"key:val"` or JSON object `bet_position`; `side_win`; `date_time` defaults to `now()`; `game_no` / `round_no` fallback; safe empty/default handling for non-nullable card and winner columns including `joker_card`, `andar_cards`, `bahar_cards`, `player_cards`, `banker_cards`; HTTP `422` validation for Roulette `winning_number` `0–36`, mismatched `GameConfig` game types, nonexistent `table_id`, non-numeric amounts, and malformed `date_time`).
  - **Station Config & Tab Binding (`game_config_id` & `resolved_tab_id`)**: `table_id` on history tables (`baccarat_history`, `andarbahar_history`, `roulette_history`, plus legacy history tables) is uncoupled from any legacy `tabs(id)` foreign key so station `GameConfig.id` values (e.g., `table_id: 3` for `AndarBahar1`) store directly alongside explicit nullable foreign keys `game_config_id -> game_configs(id)` and `resolved_tab_id -> tabs(id)`. [`GameHistoryController::store`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameHistoryController.php) resolves station `GameConfig` IDs matching `{game}` first and preserves backward-compatible `Tab.id` callers, while [`StationResultController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/StationResultController.php) and [`RouletteEngine`](file:///C:/xampp/htdocs/xplay/app/Services/RouletteEngine.php) populate both FKs on settled rounds and [`GameConfigController::destroy`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameConfigController.php) blocks deleting configs assigned to active tabs or primary tab configs.
  - `GET /api/v1/history/{game}/table/{id}` ([`GameHistoryController::byTable`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameHistoryController.php)): Session-grouped (`game_no`) history scoped to the matching station `GameConfig` (`game_config_id` / `table_id`) when `$id` matches `{game}`, or to the resolved `Tab` (`resolved_tab_id` / `tab_id`), with case-insensitive `winner` filtering, `date` filtering, and `prev_game_no`/`next_game_no` navigation. Web UI (`GET /history`) always applies strict tab-only isolation so shared station configs do not cross-leak rounds between tabs.
  - `GET /api/v1/history/{game}/tab/{tabId}` ([`GameHistoryController::byTab`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameHistoryController.php)): Paginated round history by Tab identifier (`tab_id`, `tab_number`, `id`, or `table_name`).
  - `GET /api/v1/history/{game}/{recordId}` ([`GameHistoryController::show`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameHistoryController.php)): Single record JSON payload for modal inspection.
- **Web Portal (`GET /history`, [`resources/views/history/index.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/history/index.blade.php))**:
  - Unified **Tab** filter dropdown displaying `Tab Name (Tab #ID)` (`{{ $t->table_name }} (Tab #{{ $t->tab_number ?? $t->id }})`), supporting all active games without hiding tabs based on default `game_type_id`.
  - Game-specific card rendering in [`partials/cards.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/history/partials/cards.blade.php) (`P:`/`B:` for Baccarat, `J:`/`A:`/`B:` for Andar Bahar, `#Num Color` for Roulette) and interactive detail modal (`modal-xl`, including the 156-position Roulette modal board in `roulette-modal-view` with in-modal Left/Right previous & next result navigation in [`history/index.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/history/index.blade.php)).

### 4.7 Kafka Integration Architecture & Strategy
- **Why Kafka?**
  - High throughput, fault-tolerant event streaming.
  - Decouples high-frequency station events, tab bets, and resulting from database persistence.
- **Topic Layout**:
  1. `station.events.raw`: Physical station pushes card readings / wheel outcomes.
  2. `game.rounds.settled`: Backend publishes resolved rounds and winning positions.
  3. `tab.bets.placed`: Tabs stream bet submissions to the engine.
  4. `tab.commands`: Cashier actions (Lock, Unlock, Buyin, Cashout, Enable, Disable).
  5. `tab.telemetry`: Heartbeats and connectivity pings.
- **Implementation in Laravel**:
  - Laravel Kafka worker daemon (`mateuscm/laravel-kafka` or `php-rdkafka`).
  - WebSocket broadcaster (Laravel Reverb / Centrifugo / Pusher) subscribed to Kafka events for instant push to Tabs without HTTP polling.

---

## 📐 5. Detailed Game Specifications: Roulette Addition

### 5.1 European Roulette (Single Zero 0–36)
- **Total Pockets**: 37 (Numbers 0 to 36).
- **Client Confirmed Payout Rules & DB Table Mapping**:

| DB `payout_id` | `game_type_id` | Bet Name (`bet_name`) | Bet Position (`bet_position`) | Client Ratio | `payout_multiplier` (DB) | Description |
|---|---|---|---|---|---|---|
| 15 | 3 | Straight Up | `STRAIGHT` | 35:1 | 35.000 | Single number (0–36) |
| 16 | 3 | Split | `SPLIT` | 17:1 | 17.000 | Two adjacent numbers |
| 17 | 3 | Street | `STREET` | 11:1 | 11.000 | Three numbers in a horizontal row |
| 18 | 3 | Corner | `CORNER` | 8:1 | 8.000 | Four numbers meeting at a corner |
| 19 | 3 | Line | `LINE` | 5:1 | 5.000 | Six numbers (two consecutive rows) |
| 20 | 3 | Column | `COLUMN` | 2:1 | 2.000 | 12 numbers in a vertical column |
| 21 | 3 | Dozen | `DOZEN` | 2:1 | 2.000 | 12 numbers (1-12, 13-24, 25-36) |
| 22 | 3 | Red | `RED` | 1:1 | 1.000 | 18 red numbers |
| 23 | 3 | Black | `BLACK` | 1:1 | 1.000 | 18 black numbers |
| 24 | 3 | Even | `EVEN` | 1:1 | 1.000 | 18 even numbers (2,4..36) |
| 25 | 3 | Odd | `ODD` | 1:1 | 1.000 | 18 odd numbers (1,3..35) |
| 26 | 3 | Low (1-18) | `LOW` | 1:1 | 1.000 | Numbers 1 through 18 |
| 27 | 3 | High (19-36) | `HIGH` | 1:1 | 1.000 | Numbers 19 through 36 |

*Note on Zero (0): When the ball lands on 0 (Green), all outside bets (Red, Black, Even, Odd, Low, High, Column, Dozen) lose according to standard European rules.*

---

## 🏛️ 6. Three-Module Architecture Specification (Implemented)

The system is organized into three distinct, specialized modules as requested by the client:

### 6.1 Module 1: `Game_Config` (`/game_configs`)
- **Controllers:** [`GameConfigController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameConfigController.php) (Web CRUD) and [`GameConfigApiController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/GameConfigApiController.php) (`GET /api/v1/game-configs`, `GET /api/v1/game-configs/{id}`, `GET|POST|PUT /api/v1/game-configs/{id?}/device-ip`, `GET|POST|PUT|PATCH /api/v1/game-configs/{id?}/andar-bahar-game-count`, plus `/api/game-configs/...` aliases)
- **Primary Model:** [`GameConfig`](file:///C:/xampp/htdocs/xplay/app/Models/GameConfig.php)
- **Rules Mapping:** [`GameConfigPayoutRule`](file:///C:/xampp/htdocs/xplay/app/Models/GameConfigPayoutRule.php) & [`PayoutRule`](file:///C:/xampp/htdocs/xplay/app/Models/PayoutRule.php)
- **Purpose:** Centralized configuration of game types (`Baccarat`, `Andar Bahar`, `Roulette`), serving as default rules and betting parameters for tabs deployed across the casino floor.
- **Fields & Parameters:**
  - `name`: Human-readable identifier (e.g. "Standard European Roulette", "High Roller Baccarat").
  - `device_ip`: Station / Table IP address (labeled "Table IP Address" in `create.blade.php` / `edit.blade.php`, manageable via UI or `/api/v1/game-configs/{id?}/device-ip` including auto-capture fallback).
  - `game_type_id`: Foreign key reference to `game_types`.
  - `min_bet` / `max_bet`: Pipe-separated tiered or single betting ranges (e.g. `10|25|50` and `500|1000|2000`), validated via [`PipeSeparatedNumbers`](file:///C:/xampp/htdocs/xplay/app/Rules/PipeSeparatedNumbers.php) and pair comparison.
  - `roulette_type`: Single Zero European (`european`), French with La Partage (`french`), or Double Zero (`american`).
  - `baccarat_6_commission`: Toggle between No-Commission (`1`, default in Create & Seeder — effective `B=1.000`, `B6=0.50`) and standard 5% commission (`0`, effective `B=0.950`, `B6=0.950`) without mutating stored DB rule rows.
  - `burn_card`: Number of cards burned before deal.
  - **Per-Game Bet Limit Envelopes (default `100` / `2000`):**
    - **Roulette:** `line_straightup_min/max`, `limit_split_min/max`, `limit_trio_min/max`, `limit_corner_min/max`, `limit_6_numbers_min/max`, `limit_dozen_min/max`, `limit_18_numbers_min/max`, plus `max_board_bet` validated (live JS + server, non-autofilled) against `max(Total Maximum (80%), highest *_max)` where `Total Maximum (80%) = total(payout * max value) * 0.8` sums only the seeded multipliers for Straight Up (`35`), Split (`17`), Street (`11`), Corner (`8`), and Line (`5`) (`121,600.00` when max values = `2000`).
    - **Baccarat:** `player_min/max`, `banker_min/max`, `super_6_min/max`, `tie_min/max`, `pair_bet_min/max`, plus `max_board_bet` (no 80% formula) validated (live JS + server, non-autofilled) so `max_board_bet` is never less than any configured limit `*_max` value.
    - **Andar Bahar:** `board_bet_min/max` (`Board Bet`) and `andar_bahar_game_count` ("Andar Bahar Game Count", also updated via `/api/v1/game-configs/{id?}/andar-bahar-game-count`).
  - `is_default`: Flag indicating if this configuration is the default template for newly created tabs.
  - `is_active`: Administrative enable/disable switch.
- **Payout Rules & Multipliers:**
  - In [`create.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/game_configs/create.blade.php) and [`edit.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/game_configs/edit.blade.php), the `Payout Rules & Multipliers` panel renders per-rule inputs for active state (`payout_rules[]`) and custom multiplier (`payout_multipliers[]`).
  - Active toggles and custom multipliers are stored per config in `game_config_payout_rules` ([`GameConfigPayoutRule`](file:///C:/xampp/htdocs/xplay/app/Models/GameConfigPayoutRule.php)). (Per-rule `min`/`max` editing from reverted `CR:7.1` and `payout_rules.min`/`max` from `CR:7` have been completely removed.)

---

### 6.2 Module 2: `Tab Config` (`/tabs`)
- **Controller:** [`TabController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/TabController.php)
- **Primary Model:** [`Tab`](file:///C:/xampp/htdocs/xplay/app/Models/Tab.php) (transformed from legacy `game_tables`)
- **Multi-Game Pivot:** [`TabGameConfig`](file:///C:/xampp/htdocs/xplay/app/Models/TabGameConfig.php)
- **Status & Recovery:** [`TabStatus`](file:///C:/xampp/htdocs/xplay/app/Models/TabStatus.php)
- **Purpose:** Pure terminal/hardware entity tracking each physical tablet in the venue.
- **Fields:**
  - `tab_number`: Sequential machine number (1, 2, ... 44).
  - `table_name`: Screen display name (e.g. `Amatic-1`, `Apex-13`, `VIP-40`).
  - `ip_address`: Network IP (e.g. `192.168.1.101`).
  - `active_mac`: Hardware MAC address for binding and anti-spoofing (enforced unique via `game_tables_active_mac_unique` with friendly validation & SQL error alerts).
  - `denomination`: Decimal ratio for credits (default `0.0100`).
  - `game_config_id`: Primary default game config assigned to the tab (protected from removal so every tab keeps at least one assigned config).
  - `tab_game_configs`: Pivot relation supporting **multiple game configs assigned to one tab** (allowing players to switch between Roulette, Baccarat, and Andar Bahar at the terminal), with UI & endpoint support to unassign non-primary configs via `/tabs`, `/tabs/{tab}/edit`, or the Cage Dashboard drawer (`POST|DELETE /tabs/{tab}/unassign-config`).
  - `lock_status`: `unlocked`, `locked`, `break`.
  - `status`: 1 = enabled, 0 = disabled.
  - `connection_status`: `online`, `offline`, `disconnected` (`last_seen_at` timeout `Tab::HEARTBEAT_TIMEOUT_SECONDS = 90`).
- **UI View (`resources/views/tabs/index.blade.php`):**
  - **Faithfully replicates mockup `WhatsApp Image 2026-09-15 at 9.28.14 PM.jpeg`**:
    - Top KPI strip: User (Cashier), Period, Time, Total In, Total Out, Difference, Total Bet, Total Win, Total Difference, Opening Float, Float Balance. (Note: Legacy physical slot metrics like FT In/Out, Bill In, Hand Pay, and Megapot/Tournament jackpots have been removed).
    - Left Actions card: Quick access to Bulk Add Tabs, New Single Tab, and Game Configs.
    - Table columns: `U` (Unlock/Lock badge), `NO`, `E` (Enabled Y/N), `F` (Free Y/N), `A` (Active Y/N), `NAME`, `DENOMINATION`, `CREDITS`, `PROMO`, `LAST BET`, `GAMES`, `IN`, `OUT`, `BALANCE` (green for positive, red for negative), `BET`, `CONFIG`, `ACTIONS`.
- **Bulk Tab Provisioning (`/tabs/bulk-create`):**
  - Allows cashiers/administrators to rapidly generate banks of 5, 10, 20+ tabs in a single transaction with one shared basic game configuration.
  - Supports naming prefix templates (`Amatic-`, `Apex-`, `VIP-`, `TAB-`), sequential numbering, starting IP auto-incrementation, denomination, and initial lock status.
  - Features an interactive dynamic preview table with individual inline row editing (custom numbers, names, IPs, MACs, row deletion, and custom row addition) plus live duplicate-MAC detection.
  - Automatically initializes `TabStatus` (failure recovery snapshot) and `TabGameConfig` relations for all generated tabs.
  - Every tab created in bulk retains its own distinct identity and can be edited individually at any time via `/tabs/{tab}/edit` or the Cage Dashboard drawer.

---

### 6.3 Module 3: `Dashboard` (The Cashier Cage Portal)
- **Controller:** [`DashboardController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/DashboardController.php)
- **View:** [`dashboard.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/dashboard.blade.php)
- **Purpose:** Live cashier monitoring floor and interactive cage drawer.
- **Layout & Visual Design:**
  - **Faithfully replicates mockup `WhatsApp Image 2026-09-15 at 5.26.20 PM.jpeg`**:
    - **Top KPI Strip**: Real-time totals for Cage In, Cage Out, Gross Gaming Revenue (GGR), Credits, Machines, and Active tabs (legacy FT In/Out, Bill In, Hand Pay, and Jackpot blocks removed).
    - **Responsive Tab Grid (`#tabGrid`)**: Contained responsive card grid (`minmax` auto-fill columns preventing overlap with `.cage-sidebar-panel`) showing Tab Number, Lock & Battery telemetry indicators, live active-session `player_name` + `Bet` + `Win` overlay above `table_name`, and current cash balance.
    - **Status Borders**:
      - `border-disabled`: Muted dark slate (`E = 'N'` disabled tabs).
      - `border-locked`: Golden amber (`#f59e0b`) for locked / break mode tabs (`U = 'L'`).
      - `border-not-free`: Glowing red (`#ef4444`) for occupied/active-balance tabs (`F = 'N'`).
      - `border-idle`: Bright emerald green (`#10b981`) for idle/free unlocked tabs (`F = 'Y'`).
    - **Right Sidebar**: Opening Float, Float Balance, `Day & Shift` button, `View` button (toggles to `/tabs` list view), `Logout`, and solid red `Exit` button.
- **Interactive Cashier Drawer Modal (Clicking any Tab):**
  1. **Tab Identity Banner:** Number, Name, IP, MAC, Online status, Lock status.
  2. **Live Balance & OTP:** Displays real-time balance in pure cash (no chips) and active session OTP status (`Not Set (Prompt on 1st Lock)` until player creates PIN, or the active PIN).
  3. **Cashin (Buyin):** Cashier inputs amount and optional player credentials (Name, Phone, Member Card ID). Opens session in `tab_sessions` with `otp = NULL`, sets balance in `tab_statuses`, and records `BUYIN` in `table_ledgers`. (Player will set desired OTP on first lock).
  4. **Cashout:** Shows redeemable balance, records `CASHOUT` in `table_ledgers`, closes session in `tab_sessions`, zeroes tab balance, and resets OTP back to `NULL`.
  5. **Lock / Unlock:** Cashier emergency lock / override toggle between active play and Break Mode without losing the player's balance or OTP.
  6. **Cashier Side Game Config Assignment & Unassignment:** Cashier can add additional game configs (optionally setting as primary `game_config_id`), switch primary among assigned configs, or unassign non-primary configs that are no longer needed (`POST|DELETE /dashboard/tab/{id}/unassign-config`). Primary game configs and the last remaining config on a tab are strictly protected from unassignment.
  7. **Disaster Recovery:** Displays the active recovery snapshot and allows instant push/sync to the physical tab hardware.

---

## 🛡️ 7. Failure Management & Session Restoration System

A core client mandate is absolute resilience against hardware reboot, power outages, app crashes, and Wi-Fi drops.

```mermaid
sequenceDiagram
    autonumber
    participant Tab as Tab Client (Android/Web Tablet)
    participant API as XPlay Backend (API / Socket)
    participant StatusDB as tab_statuses Table
    participant Ledger as Cage Ledger Table

    Note over Tab,StatusDB: Normal Session Play
    API->>StatusDB: Update balance, game_no, OTP, & recovery_data snapshot
    
    Note over Tab: TAB CRASHES / POWER OUTAGE / NETWORK LOSS
    Tab-->>Tab: Reboot & Hardware Initialized
    
    Note over Tab,API: State Restoration Flow
    Tab->>API: POST /api/v1/tabs/{id}/restore (with MAC / hardware ID)
    API->>StatusDB: Fetch latest tab_statuses record & recovery_data
    StatusDB-->>API: Active Session ID, OTP, Current Balance, Player, Active Game Config
    API-->>Tab: HTTP 200 with restored_state JSON payload
    Note over Tab: Tab renders exact screen, restores balance & session OTP without loss
```

- **Persistence Table:** [`tab_statuses`](file:///C:/xampp/htdocs/xplay/app/Models/TabStatus.php)
  - Updated atomically on every bet, win, buyin, and cashout.
  - Contains `recovery_data` JSON snapshot storing `tab_id`, `tab_name`, `session_id`, `otp`, `player_name`, `balance`, `game_config_id`, `timestamp`.
- **API Endpoints:**
  - `GET /api/v1/tabs/{id}/status`: Live health and state poll.
  - `POST /api/v1/tabs/{id}/restore`: Restores active session and balance immediately upon reboot.
  - `POST /api/v1/tabs/{id}/heartbeat`: Background keepalive tracking `last_seen_at`.

---

## 📅 8. Phased Implementation Roadmap

- [x] **Phase 1: Project Discovery & Reference Specification**
  - [x] Codebase audit of `gamemgt` copy.
  - [x] Analysis of casino virtuals/ETG system mechanics.
- [x] **Phase 2: Codebase Pruning & Legacy gamemgt Cleansing**
  - [x] Removed unused game models (DT, 3CP, BJ, MF, CW presets and history).
  - [x] Removed `TableFloat`, `TableFloatController`, `ShoeType`, and `ShoeTypeSeeder`.
  - [x] Removed unrun/pending migrations for deleted presets and shoe types.
  - [x] Updated seeders: `GameTypeSeeder` (BAC, AB, ROL) and `PayoutRuleSeeder` (with client-confirmed Roulette rules).
  - [x] Created core Virtuals models: `Tab`, `TabStatus`, `TabSession`, `RouletteHistory`, `RoulettePreset`.
  - [x] Cleaned all controllers, traits, and views of legacy dependencies.
- [x] **Phase 3: Module 1 (`Game_Config`) Implementation**
  - [x] Created `game_configs` and `game_config_payout_rules` database schema.
  - [x] Created `DefaultGameConfigSeeder` with standard templates for Roulette, Baccarat, and Andar Bahar.
  - [x] Built `GameConfigController` and Blade views (`index`, `create`, `edit`).
- [x] **Phase 4: Module 2 (`Tab Config`) Implementation**
  - [x] Transformed `game_tables` into `tabs` with MAC, IP, Denomination, and `tab_game_configs` multi-game assignment.
  - [x] Created `TabSeeder` seeding 42 machines matching the client screenshot.
  - [x] Built `TabController` and `resources/views/tabs/index.blade.php` matching `WhatsApp Image 2026-09-15 at 9.28.14 PM.jpeg`.
  - [x] Implemented Tab CRUD (`create`, `edit`, `store`, `update`, `destroy`, `toggleLock`, `deactivate`, `restore`, `unregisterMac`).
  - [x] Implemented bulk tab creation (`tabs.bulk_create` / `tabs.bulk_store`) with multi-layer duplicate MAC address validation (client-side interactive warnings, server batch uniqueness, database uniqueness with conflict details, and SQL exception catching with dismissible UI alerts).
- [x] **Phase 5: Module 3 (`Dashboard` - Cashier Cage) Implementation**
  - [x] Built 7-column card grid in `resources/views/dashboard.blade.php` matching `WhatsApp Image 2026-09-15 at 5.26.20 PM.jpeg`.
  - [x] Tab card live session details: for active tabs with an active session, displays Player Name, Current Bet, and Current Win directly above the Tab Name.
  - [x] Dynamic tab border status color mapping: Red (`#ef4444`) for occupied/in-use (`F = 'N'`), Golden Amber (`#f59e0b`) for locked/break mode, Emerald Green (`#10b981`) for free/idle (`F = 'Y'`), and Slate (`#334155`) for disabled.
  - [x] Configured KPI header strip (User, Period, Time, Total In, Total Out, Diff, Total Bet, Total Win, Total Diff, Machines, Active). Legacy physical slot elements (FT In/Out, Bill In, Jackpots) pruned.
  - [x] Implemented interactive cashier drawer modal on tab card click.
  - [x] Implemented Cage Cashin (Buyin) with player-generated OTP flow: session opens with `otp = NULL` and remains null until player sets it.
  - [x] Implemented Break Mode with on-tablet prompt for player to generate desired session OTP on first lock, preserving session and OTP across breaks until cashout.
  - [x] Implemented endpoints: `POST /api/v1/tabs/{id}/lock`, `POST /api/v1/tabs/{id}/unlock`, `POST /api/v1/tabs/{id}/set-otp`.
  - [x] Implemented Cage Cashout with automatic session completion, zero-balance settlement, and OTP reset to null.
  - [x] Implemented cashier-side Game Config assignment and switching directly from dashboard.
  - [x] Created automated test suite `tests/Feature/TabOtpLifecycleTest.php` (7 passed, 23 assertions, 100% passing).
- [x] **Phase 6: Failure Management & Disaster Recovery**
  - [x] Created `tab_statuses` table storing live balances and JSON recovery snapshots.
  - [x] Built `TabApiController` with `POST /api/v1/tabs/{id}/restore` endpoint for crash recovery.
  - [x] Created automated test suite `tests/Feature/VirtualsModulesTest.php` (7 tests, 38 assertions, 100% passing).
- [x] **Phase 7: Station Middleware Receiver, Live Resulting Engine & 156-Position Visual History Modal**
  - [x] Created `roulette_history` database table migration and updated [`RouletteHistory`](file:///C:/xampp/htdocs/xplay/app/Models/RouletteHistory.php) model.
  - [x] Implemented [`RouletteEngine`](file:///C:/xampp/htdocs/xplay/app/Services/RouletteEngine.php) supporting:
    - **156 Physical Bet Coordinates Specification:** Strictly mapped indices `0` to `156` matching hardware schematic `WhatsApp Image 2026-10-21 at 6.49.23 PM.jpeg`:
      - `0..143`: Inside grid coordinates (24 vertical coordinate columns $\times$ 6 rows: Straights, Splits, Corners, Streets, Lines, Trios, First Four).
      - `144`: Straight Up 0 (Zero pocket).
      - `145..147`: 1st Dozen (1-12), 2nd Dozen (13-24), 3rd Dozen (25-36).
      - `148..153`: Low (1-18), Even, Red, Black, Odd, High (19-36).
      - `154..156`: Column 3 (Row 1), Column 2 (Row 2), Column 1 (Row 3).
    - Multipliers: Straight Up (35:1), Split (17:1), Street (11:1), Corner (8:1), Line (5:1), Column (2:1), Dozen (2:1), Red/Black (1:1), Even/Odd (1:1), Low/High (1:1).
    - Call Bets: `0-SPIEL`, `SERIES 0/2/3`, `ORPHELINS`, `SERIES 5/8`, `CROWN`, `NEIGHBOURS`.
    - Automated bet evaluation, multi-tab resulting, and atomic `tab_statuses` balance crediting.
  - [x] Built Station Middleware Receiver & Tab Bet API ([`StationResultController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/StationResultController.php)):
    - `POST /api/v1/station/{tableId}/roulette/result`: Station middleware pushes drawn winning number (0–36) and settles round.
    - `POST /api/v1/tabs/{id}/bet`: Tab bet placement endpoint with balance & lock validations.
    - `POST /api/v1/roulette/settle`: Direct round resolution endpoint.
  - [x] Built Modal Overlay Popup History View ([`history/index.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/history/index.blade.php)):
    - Clean tabular list on `/history` matching Baccarat & Andar Bahar UX.
    - Interactive overlay popup (`modal-xl`) triggered on row click.
    - Renders the full Visual Roulette Table inside the modal with:
      - All 156 purple numbered betting dots matching `WhatsApp Image 2026-10-21 at 6.49.23 PM.jpeg`.
      - Interactive toggle: Show / Hide position numbers (0-156).
      - Casino chip markers located directly on the physical betting coordinates.
      - Animated gold halo highlighting the winning pocket.
      - Full placed bets breakdown table showing Position #, Bet Name, Rule Type, Covered Numbers, Wager, Multiplier, Outcome, and Payout Win.
  - [x] Created test suite [`RouletteResultingTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/RouletteResultingTest.php) (5 passed, 57 assertions, 100% passing).
  - [x] **Game History Module Overhaul & Multi-Game Fixes (`CR:7` & `CR:8`)**:
    - Renamed "Table" filter to "Tab" and unified display as `Tab Name (Tab #ID)`.
    - Removed redundant separate "Tab ID" filter and removed the JavaScript listener that previously hid tab choices when changing game types.
    - Fixed Baccarat and Andar Bahar viewing, session pagination, case-insensitive winner filtering, and bidirectional `table_id` / `tab_id` matching in [`GameHistoryController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameHistoryController.php).
    - Hardened `POST /api/v1/history/{game}` (`store`) with automatic `date_time` / `game_no` / `bet_amount` / `win_amount` / `current_credit` defaults, safe empty-value fallbacks for non-nullable card and winner columns (`joker_card`, `andar_cards`, `bahar_cards`, `player_cards`, `banker_cards`), flexible list/key-value parsing (`parseListField`, `parseKeyValueString`) for Postman JSON & form-data strings, and HTTP `422` validation errors for missing/invalid Roulette `winning_number`, nonexistent `table_id`, numeric bounds, and invalid dates.
    - Fixed modal JavaScript `renderDetail()` / `renderCards()` handling in [`history/index.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/history/index.blade.php) and multi-card display in [`history/partials/cards.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/history/partials/cards.blade.php).
    - Verified via [`GameHistoryModuleTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/GameHistoryModuleTest.php) (**12 passed, 46 assertions**).
  - [x] **Payout Rules & Game Config Cleanup + Andar Bahar Game Count (`CR:7.1` Reverted)**:
    - Reverted `CR:7.1` and completely removed `payout_rules.min` / `payout_rules.max` columns and functionality via [`2026_11_26_000001_remove_min_max_from_payout_rules_table.php`](file:///C:/xampp/htdocs/xplay/database/migrations/2026_11_26_000001_remove_min_max_from_payout_rules_table.php), [`PayoutRuleSeeder.php`](file:///C:/xampp/htdocs/xplay/database/seeders/PayoutRuleSeeder.php), [`PayoutRule`](file:///C:/xampp/htdocs/xplay/app/Models/PayoutRule.php), [`PayoutRuleController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/PayoutRuleController.php), [`payout_rules/index.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/payout_rules/index.blade.php), [`appjs.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/components/appjs.blade.php), [`TabApiController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/TabApiController.php), and [`FormatsGameTable`](file:///C:/xampp/htdocs/xplay/app/FormatsGameTable.php).
    - Removed `side_min_bet` and `side_max_bet` from all game configs ([`2026_11_26_000002_update_game_configs_side_bet_and_ab_game_count.php`](file:///C:/xampp/htdocs/xplay/database/migrations/2026_11_26_000002_update_game_configs_side_bet_and_ab_game_count.php), [`GameConfig`](file:///C:/xampp/htdocs/xplay/app/Models/GameConfig.php), [`GameConfigController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameConfigController.php), [`DefaultGameConfigSeeder`](file:///C:/xampp/htdocs/xplay/database/seeders/DefaultGameConfigSeeder.php), [`game_configs`](file:///C:/xampp/htdocs/xplay/resources/views/game_configs), and [`TabApiController::configuration`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/TabApiController.php)).
    - Added `andar_bahar_game_count` (`Andar Bahar Game Count`) to the Andar Bahar Parameters section in [`create.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/game_configs/create.blade.php) and [`edit.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/game_configs/edit.blade.php), displayed in [`index.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/game_configs/index.blade.php), persisted in [`GameConfigController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameConfigController.php), and exposed in related APIs (`GET /api/v1/game-configs`, `GET /api/v1/tabs/{id}/configuration`, `GET /api/v1/tabs`, `GET /api/v1/tabs/{id}`, `GET /api/v1/tabs/by-mac/{mac}`, and `POST /api/v1/tabs/{id}/restore`).
    - Verified via [`GameConfigAndPayoutCleanupTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/GameConfigAndPayoutCleanupTest.php).
  - [x] **U, E, F, A Status Workflow, Telemetry & Balance Logs (`CR:2`, `CR:4`, `CR:6`)**:
    - Implemented atomic `TabBalanceService`, monotonic `balance_version`, `tab_balance_logs`, real-time heartbeat sync (`Tab::isOnline()`, `Tab::syncStaleConnections()`, `HEARTBEAT_TIMEOUT_SECONDS = 90`), single-tab heartbeat telemetry relay, and batch station telemetry API (`StationResultController::syncTelemetry`).
  - [x] **Continuous Tab Meters Module (`/meters`)**:
    - Added persistent cumulative lifetime ledger tables (`tab_meters` and `tab_meter_logs` via [`2026_12_14_000001_create_tab_meters_tables.php`](file:///C:/xampp/htdocs/xplay/database/migrations/2026_12_14_000001_create_tab_meters_tables.php)) with models [`TabMeter`](file:///C:/xampp/htdocs/xplay/app/Models/TabMeter.php) and [`TabMeterLog`](file:///C:/xampp/htdocs/xplay/app/Models/TabMeterLog.php).
    - Built [`TabMeterService`](file:///C:/xampp/htdocs/xplay/app/Services/TabMeterService.php) to continuously calculate `Coin In`, `Coin Out`, `Total In`, `Total Out`, `Manual Add Credit`, `Cancel Credit`, `Games Played`, `Net Win`, and `RTP %` across Cage Cashin/Cashout ([`DashboardController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/DashboardController.php), [`TabController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/TabController.php)), [`TabBalanceService`](file:///C:/xampp/htdocs/xplay/app/Services/TabBalanceService.php), [`TableLedgerController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/TableLedgerController.php), and deduplicated [`GameHistoryController::store`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/GameHistoryController.php) (`(tab_id, game_no)`), never resetting on session end, cashout, or game day change.
    - Built [`MeterController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/MeterController.php), [`meters/index.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/meters/index.blade.php), sidebar entry in [`sidebar.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/components/sidebar.blade.php), live refresh (`/meters/live-data`), audit log modal (`/meters/{tab}/logs`), CSV export (`/meters/export`), and API endpoints (`GET /api/v1/meters`, `GET /api/v1/meters/{tab}`).
  - [x] **Roles, Permissions & Users Module Alignment**:
    - Aligned [`Permission::catalog()`](file:///C:/xampp/htdocs/xplay/app/Models/Permission.php) & [`2026_12_17_000001_align_roles_permissions_and_users_with_xplay_modules.php`](file:///C:/xampp/htdocs/xplay/database/migrations/2026_12_17_000001_align_roles_permissions_and_users_with_xplay_modules.php) with active XPLAY modules (`dashboard`, `tabs`, `game_configs`, `chips`, `history`, `ledger`, `reports`, `meters`, `roles`, `users`, `utilities`), removing legacy `create-game_tables` / `assign-permissions` / commented `gamemgt` clutter and making `users.card_id` nullable.
    - Seeded standard XPLAY roles ([`Role::defaultDefinitions()`](file:///C:/xampp/htdocs/xplay/app/Models/Role.php): `Admin`, `Supervisor`, `Cashier`, `Viewer`) via [`RoleSeeder`](file:///C:/xampp/htdocs/xplay/database/seeders/RoleSeeder.php) and [`RolePermissionSeeder`](file:///C:/xampp/htdocs/xplay/database/seeders/RolePermissionSeeder.php).
    - Enforced granular `permission:` middleware across all active routes in [`routes/web.php`](file:///C:/xampp/htdocs/xplay/routes/web.php), active-user checks in [`CheckPermission`](file:///C:/xampp/htdocs/xplay/app/Http/Middleware/CheckPermission.php), permission-gated sidebar & action controls, and [`User::defaultLandingRoute()`](file:///C:/xampp/htdocs/xplay/app/Models/User.php) post-login redirect.
    - Hardened [`RoleController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/RoleController.php) and [`UserController`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/UserController.php) (system `admin` role protection, self/last-admin deactivation guards, working role delete confirmation, nullable `card_id`, role/status filters, and PSR-4 controller naming).
- [ ] **Phase 8: Kafka Real-Time Messaging Layer**
  - [ ] Deploy Kafka producers for station events, resulting, and cashier tab commands.

---

## 🔧 9. Tab Status States ('U', 'E', 'F', 'A') & Telemetry Architecture

In the XPLAY ETG / Tab-Based Casino Gaming System, `U`, `E`, `F`, and `A` represent the four core status columns displayed in the Tab Management Table ([`tabs/index.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/tabs/index.blade.php)). They also directly dictate the visual border states on the Cashier Cage Dashboard ([`dashboard.blade.php`](file:///C:/xampp/htdocs/xplay/resources/views/dashboard.blade.php#L346-L355)).

  ### Quick Reference
   State │ Column Title        │ Full Name                 │             UI Values              │ Underlying Model Fields
  ───────┼─────────────────────┼───────────────────────────┼────────────────────────────────────┼──────────────────────────────────────────
     U   │ Unlock / Lock       │ Unlock State              │       U (Unlocked)L (Locked)       │ tabs.lock_status,
         │ status              │                           │                                    │ tab_statuses.lock_status
     E   │ Enabled             │ Operational Enablement    │ Y (Yes / Enabled)N (No / Disabled) │ tabs.status, tab_statuses.status
     F   │ Free / Occupied     │ Occupancy / Credit State  │  Y (Yes / Free)N (No / Occupied)   │ tab_statuses.current_balance,
         │                     │                           │                                    │ tab_statuses.status
     A   │ Active / Online     │ Network / Hardware Online │  Y (Yes / Online)N (No / Offline)  │ tabs.connection_status,
         │                     │                           │                                    │ tab_statuses.connection_status
  ──────
  ### 1. State 'U' — Unlock / Lock Status
  Indicates whether the tablet terminal is currently accessible for wagering or locked in Break Mode while a patron steps away.
  • UI Display:
      • U (Green badge): Unlocked — ready for immediate gameplay.
      • L (Red badge): Locked — screen is secured by a player PIN or cashier lock.
  • When and How it is SET to Locked ('L'):
      • Player Break Mode: When the player steps away and taps Lock on the tablet screen (POST /api/v1/tabs/{id}/lock handled by
      TabApiController::lock()). On first lock of a session, the player enters a 4–10 digit PIN which is persisted to tab_sessions.otp and
      tab_statuses.current_otp.
      • Cashier Remote Lock: Cashier clicks Lock in the Drawer Modal (POST /dashboard/tab/{id}/toggle-lock via
      DashboardController::toggleLock()) or in the tab list view (TabController::toggleLock()).
      • Tab Administration: An admin manually sets lock_status = 'locked' during tab creation or editing.
  • When and How it is UNSET to Unlocked ('U'):
      • Player PIN Unlock: Player returns and submits their session PIN on the tablet (POST /api/v1/tabs/{id}/unlock handled by
      TabApiController::unlock()).
      • Cashier Remote Override: If a player forgets their PIN, the Cashier unlocks the tab from the dashboard drawer with override = true
      (DashboardController::toggleLock()).
      • Session Lifecycle Events:
          • BUYIN: Starting a session via DashboardController::cashin() initializes the tab in unlocked state.
          • CASHOUT: Redeeming chips and clearing the tab resets lock_status back to unlocked (TabBalanceService).


  ──────
  ### 2. State 'E' — Enabled / Disabled Status

  Represents the administrative availability of the tablet hardware in the casino pit.

  • UI Display:
      • Y (Green text): Enabled — active machine eligible for floor use.
      • N (Red text): Disabled — taken out of service (maintenance, defect, floor rearrangement).
  • When and How it is SET to Enabled ('Y'):
      • Tab Provisioning: Newly created single tabs or bulk batches default to status = 1 (TabController::store() and
      TabController::bulkStore()).
      • Admin Enable / Restore: Admin clicks Enable on a tab (POST /tabs/{tab}/restore handled by TabController::restore()), which updates
      tabs.status = 1 and resets tab_statuses.status = 'idle'.
      • Tab Edit: Admin checks the "Tab Enabled" switch in TabController::update() ($request->boolean('status')), which saves tabs.status = 1
      and restores tab_statuses.status to 'idle' (or 'active' if balance > 0).
  • When and How it is UNSET to Disabled ('N'):
      • Admin Deactivate: Admin clicks Disable (POST /tabs/{tab}/deactivate handled by TabController::deactivate()), which updates tabs.
      status = 0 and sets tab_statuses.status = 'disabled'.
      • Tab Edit: Admin unchecks the "Tab Enabled" switch in TabController::update(). A hidden fallback input ensures status = 0 is sent,
      updating tabs.status = 0 and setting tab_statuses.status = 'disabled'.
      • In the Cashier Dashboard, disabled tabs show a muted slate border (.border-disabled) with 60% opacity.
  ──────
  ### 3. State 'F' — Free / Occupied Status
  Indicates whether a terminal is vacant and available for a new patron, or currently occupied by an active player with credits loaded.

  • Evaluation Logic (index.blade.php:254):
    $isFree = (!$status || $status->status === 'idle' || $status->current_balance == 0);

  • UI Display:
      • Y (Green text): Free / Idle — no patron is playing; credits are 0.00; ready for buy-in.
      • N (Red text): Occupied / In-use — a customer session is active and holding a credit balance (current_balance > 0).
  • When and How it is UNSET from Free to Occupied (F = 'N'):
      • Cashier BUYIN (Cashin): When a player deposits cash at the cage, the Cashier submits DashboardController::cashin() or
      TabController::cashin().
          • Opens an active TabSession (status = 'active').
          • Sets tab_statuses.current_balance = amount and tab_statuses.status = 'active'.
          • Because current_balance > 0, $isFree becomes false (F = 'N').
      • On the dashboard, occupied tabs turn Glowing Red (border-not-free).
  • When and How it is SET back to Free (F = 'Y'):
      • Cashier CASHOUT: When the player finishes playing and redeems their funds via DashboardController::cashout() or
      TabController::cashout().
          • Closes the active TabSession (status = 'completed').
          • Sets tab_statuses.current_balance = 0.00, clears current_otp = null, and resets tab_statuses.status = 'idle'.
          • $isFree evaluates to true (F = 'Y').
      • On the dashboard, free tabs turn Emerald Green (border-idle).
  ──────
  ### 4. State 'A' — Active / Online Status
  Represents physical device telemetry and network connectivity over the casino Wi-Fi/LAN.

  • Evaluation Logic (Tab::isOnline()):
    $isOnline = !empty($tab->ip_address) && !empty($tab->active_mac) && $tab->connection_status === 'online' && $tab->last_seen_at && $tab->last_seen_at->gte(now()->subSeconds(90));

  • UI Display:
      • Y (Green text): Online / Active — tablet is bound to hardware (IP + MAC registered) AND actively reporting periodic heartbeats.
      • N (Red text): Offline / Disconnected — tablet has lost power, Wi-Fi dropped, timed out (>90s), or lacks hardware registration.
  • When and How it is SET to Online ('Y'):
      • Heartbeat Ping: The tablet client continuously pings POST|GET /api/v1/tabs/{id}/heartbeat (TabApiController::heartbeat()). If the tab
      is registered with IP and MAC, each ping updates:
        $tab->update(['connection_status' => 'online', 'last_seen_at' => now()]);
      • Hardware MAC Binding: Upon tablet boot, it registers its MAC address via POST /api/v1/tabs/{id}/register-mac
      (TabApiController::registerMac()), which binds active_mac and ip_address and sets connection_status = 'online' and last_seen_at = now().
      • Failure Recovery / Reboot: After a browser refresh or tablet restart, calling POST /api/v1/tabs/{id}/restore
      (TabApiController::restore()) restores state and marks it online if hardware is registered.
  • When and How it is UNSET to Offline ('N'):
      • Missing Hardware Registration: If active_mac is null/empty OR ip_address is null/empty, the tab is strictly considered offline ('N').
      • Connection Timeout (No constant heartbeat): If last_seen_at is null or older than 90 seconds (HEARTBEAT_TIMEOUT_SECONDS), the tab
      is offline ('N').
      • Automatic Stale Sync: Tab::syncStaleConnections() executes during dashboard and tab queries to synchronize stale database
      records to connection_status = 'offline'.
      • MAC Conflict Reassignment: If another physical tablet registers using a MAC address previously tied to this tab, the previous tab
      is detached and set to connection_status = 'offline' (TabApiController::registerMac()).
      • MAC Unregistration: Admin explicitly detaches the MAC via POST /tabs/{tab}/unregister-mac (TabController::unregisterMac()), which
      sets active_mac = null and connection_status = 'offline'.
      • Middleware Telemetry Disconnect: If middleware reports `tab_connected: false` or `is_connected: false` via heartbeat relay or batch station telemetry, the tab is immediately marked offline ('N') with the disconnect reason recorded.

  ──────
  ### 5. Telemetry Architecture & Proxy Heartbeat Solutions
  In production, patron tablets communicate over a local pit network where Station Middleware acts as an aggregator. Two telemetry patterns are fully supported to guarantee accurate physical reachability:

  #### Solution 1: Enhanced Single-Tab Telemetry Heartbeat Relay
  * **Endpoint:** `POST|GET /api/v1/tabs/{id}/heartbeat` (handled by [`TabApiController::heartbeat`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/TabApiController.php))
  * **Payload Parameters:**
    * `tab_connected` (boolean, optional, default `true`): Set to `false` when middleware cannot reach physical tablet.
    * `disconnect_reason` (string, optional): e.g. `"wifi_drop"`, `"ping_timeout"`, `"power_off"`.
    * `battery` (integer 0-100, optional): Tablet battery charge percentage.
    * `is_charging` (boolean, optional): Whether tablet is plugged in / on charging dock.
    * `wifi_rssi` (integer in dBm, optional): e.g. `-55` (strong), `-82` (weak).
    * `app_version` (string, optional): Client application build version.
  * **Behavior:** Persists diagnostic telemetry into `tab_statuses.recovery_data['telemetry']`. If `tab_connected: false`, tab is immediately marked `connection_status: 'offline'` ('A' = 'N').

  #### Solution 2: Batch Station Telemetry API
  * **Endpoints:**
    * `POST /api/v1/station/{tableId}/telemetry`
    * `POST /api/v1/station/tabs/telemetry`
    * `POST /api/v1/station/telemetry` (handled by [`StationResultController::syncTelemetry`](file:///C:/xampp/htdocs/xplay/app/Http/Controllers/Api/StationResultController.php))
  * **Payload:**
    ```json
    {
      "station_id": 1,
      "tabs": [
        {
          "tab_id": 1,
          "is_connected": true,
          "battery": 88,
          "is_charging": true,
          "wifi_rssi": -54,
          "app_version": "1.4.2"
        },
        {
          "tab_number": 2,
          "is_connected": false,
          "disconnect_reason": "wifi_drop",
          "battery": 15
        }
      ]
    }
    ```
  * **Behavior:** Processes all tabs in the pit station atomically in a single network round-trip. Updates each tab's online status (`isOnline`), heartbeat timestamp (`last_seen_at`), and persists hardware metrics to `tab_statuses.recovery_data['telemetry']`.

  ──────
  ### 6. Summary of Dashboard Visual Mapping

  The 4 states work together to control the card appearance on the Cashier Dashboard (`resources/views/dashboard.blade.php`):

    E = 'N' (Disabled)  ──>  Slate Grey Border (.border-disabled)
    U = 'L' (Locked)    ──>  Golden Amber Border (.border-locked)
    F = 'N' (Occupied)  ──>  Glowing Red Border (.border-not-free)
    F = 'Y' (Free/Idle) ──>  Emerald Green Border (.border-idle)

  ---

## 🧪 10. Feature Test Suites (`tests/Feature/`)

- [`BulkTabCreationTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/BulkTabCreationTest.php): Bulk tab provisioning & config linking.
- [`TabBulkDuplicateMacTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/TabBulkDuplicateMacTest.php): Multi-layer duplicate MAC validation & error alerting.
- [`TabOtpLifecycleTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/TabOtpLifecycleTest.php): Player-generated OTP lifecycle (`NULL` until first lock, cashout reset).
- [`TabHeartbeatAndBalanceTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/TabHeartbeatAndBalanceTest.php): Atomic `TabBalanceService`, `balance_version` sync, `tab_balance_logs`.
- [`TabStatusEAndATest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/TabStatusEAndATest.php): Operational enablement (`E`) & online/heartbeat timeout (`A`).
- [`StationTabTelemetryTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/StationTabTelemetryTest.php): Single-tab relay & batch station telemetry sync.
- [`GameConfigDeviceIpTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/GameConfigDeviceIpTest.php): Game config `device_ip` CRUD and API endpoints.
- [`GameConfigAndPayoutCleanupTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/GameConfigAndPayoutCleanupTest.php): Removal of `payout_rules.min`/`max`, `side_min_bet`/`side_max_bet`, `commission`, `natural`, `limit_sidebet`, and `limit_1st_bet`/`limit_2nd_bet`; Roulette (`max(Total Maximum 80%, highest *_max)` using only Straight Up/Split/Street/Corner/Line payouts = `121,600.00` at max `2000`)/Baccarat (highest limit `*_max` validation without 80% formula + No-Commission default)/AndarBahar (`Board Bet` Min/Max + `andar_bahar_game_count`) limits, dynamic Baccarat Commission Mode resolution, and complete `/api/v1/game-configs` + AB-only `andar-bahar-game-count` APIs.
- [`RouletteResultingTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/RouletteResultingTest.php): 156-position Roulette resulting engine, station settlement, and history view (modal Prev/Next navigation, position dots hidden by default).
- [`GameHistoryModuleTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/GameHistoryModuleTest.php): History Tab filter, Baccarat/Andar Bahar/Roulette API & web view, null/missing card safeguarding.
- [`MetersModuleTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/MetersModuleTest.php): Continuous lifetime meter calculations across sessions, cashouts, game day changes, ledger APIs, and deduplicated history rounds.
- [`TabGameConfigUnassignTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/TabGameConfigUnassignTest.php): Multi-game config assignment, switching primary, unassigning non-primary configs from Dashboard & Tab management, and primary/minimum-one protection.
- [`RolePermissionUserAlignmentTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/RolePermissionUserAlignmentTest.php): XPLAY-aligned permission catalog, legacy permission removal, route/sidebar enforcement, role CRUD/delete protection, nullable `card_id`, and user deactivation guards.
- [`VirtualsModulesTest.php`](file:///C:/xampp/htdocs/xplay/tests/Feature/VirtualsModulesTest.php): Core GameConfig, TabConfig, Dashboard card/session rendering, and crash recovery.

*Update this document after every implementation.*