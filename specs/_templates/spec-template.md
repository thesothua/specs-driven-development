# Feature Specification: [Feature Title]

- **Spec ID**: `NNN-short-slug`
- **Status**: `Draft` | `In Review` | `Approved` | `Implemented` | `Verified`
- **Owner**: [Author / Stakeholder]
- **Constitution Check**: Aligns with [constitution.md](../constitution.md)
- **Depends On**: [None | `NNN-prerequisite-spec`]

> **Rule**: Describe **WHAT** the system must do and **WHY**, from the user and business perspective. Do **not** include database schemas, class names, routes, or framework implementation details here.

---

## 1. Problem & Goal

[Concise summary of the POS workflow problem being solved and the business outcome.]

## 2. Actors & Permissions

| Actor | Role / Capabilities in this Feature |
| --- | --- |
| [e.g., Cashier] | [What they can do] |
| [e.g., Store Manager] | [What they can approve or override] |

## 3. User Scenarios & Acceptance Criteria

### Scenario 1: [Primary happy path] (Priority: P1)

**Story**: As a [actor], I want to [action], so that [outcome].

- **AC-1.1**: Given [precondition], when [action], then [observable result].
- **AC-1.2**: Given [precondition], when [action], then [observable result].

### Scenario 2: [Secondary or failure/edge scenario] (Priority: P2)

**Story**: As a [actor], I want to [action], so that [outcome].

- **AC-2.1**: Given [precondition], when [action], then [observable error or safeguard].

## 4. Functional Requirements

- **FR-1**: The system MUST [clear, testable requirement].
- **FR-2**: The system MUST [clear, testable requirement].
- **FR-3**: The system MUST NOT [explicit prohibition / invariant].

## 5. Domain Rules & Edge Cases

- **Money & Rounding**: [Currency, tax, discount, or rounding behavior relevant to this feature]
- **Concurrency & Atomicity**: [e.g., stock reservation, duplicate submission, shift lock]
- **Auditability**: [What actions must be recorded immutably and who performed them]
- **Edge Cases**:
  - [Boundary condition 1]
  - [Boundary condition 2]

## 6. Out of Scope

- [Explicitly excluded capability 1]
- [Explicitly excluded capability 2]

## 7. Open Questions (`[NEEDS CLARIFICATION]`)

> Resolve every item below before moving to `plan.md`.

- [ ] `[NEEDS CLARIFICATION]`: [Unresolved product or business rule question]

## 8. Success Criteria

- [ ] Every `AC-*` has automated verification passing.
- [ ] Every `FR-*` is satisfied without violating [constitution.md](../constitution.md).
- [ ] All `[NEEDS CLARIFICATION]` markers are resolved.
