# BRACU Platform - Entity Relationship Diagram

```mermaid
erDiagram
    %% Core User Management
    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        enum role
        timestamp created_at
        enum status
    }

    %% Academic System
    COURSES {
        int id PK
        int tutor_id FK
        varchar course_code
        text description
        decimal fees
        timestamp created_at
    }

    COURSE_REQUESTS {
        int id PK
        int course_id FK
        int student_id FK
        enum status
        timestamp created_at
    }

    STUDY_MATERIALS {
        int id PK
        int user_id FK
        varchar course_code
        varchar title
        text description
        varchar file_path
        varchar tags
        timestamp created_at
    }

    TUTOR_POSTS {
        int id PK
        int user_id FK
        varchar title
        text description
        varchar course_code
        enum status
        timestamp created_at
    }

    %% Job Portal System
    JOB_POSTS {
        int id PK
        varchar title
        text description
        varchar company
        varchar salary
        int posted_by FK
        text requirements
        enum status
        timestamp created_at
    }

    JOB_APPLICATIONS {
        int id PK
        int job_id FK
        int student_id FK
        tinyint approved_chat
        timestamp created_at
    }

    %% Communication Systems
    MESSAGES {
        int id PK
        int job_id FK
        int sender_id FK
        int receiver_id FK
        text message
        timestamp created_at
    }

    COURSE_MESSAGES {
        int id PK
        int course_id FK
        int sender_id FK
        int receiver_id FK
        text message
        timestamp created_at
    }

    %% Forum System
    FORUM_POSTS {
        int id PK
        varchar title
        text content
        int user_id FK
        varchar tags
        int views
        tinyint is_flagged
        timestamp created_at
        timestamp updated_at
    }

    FORUM_REPLIES {
        int id PK
        int post_id FK
        int user_id FK
        text content
        tinyint is_flagged
        timestamp created_at
    }

    BOOKMARKS {
        int id PK
        int user_id FK
        int post_id FK
        timestamp created_at
    }

    %% Collaboration System
    COLLAB_GROUPS {
        int id PK
        int creator_id FK
        varchar course_code
        varchar title
        text description
        varchar group_name
        int max_members
        datetime created_at
    }

    GROUP_CHAT {
        int id PK
        int group_id FK
        int user_id FK
        text message
        timestamp created_at
    }

    %% Content Management
    POSTS {
        int id PK
        int user_id FK
        varchar title
        text content
        enum status
        timestamp created_at
    }

    %% Relationships
    
    %% User-based relationships
    USERS ||--o{ COURSES : "tutors create"
    USERS ||--o{ COURSE_REQUESTS : "students request"
    USERS ||--o{ STUDY_MATERIALS : "uploads"
    USERS ||--o{ TUTOR_POSTS : "creates"
    USERS ||--o{ JOB_POSTS : "posts"
    USERS ||--o{ JOB_APPLICATIONS : "applies"
    USERS ||--o{ MESSAGES : "sends/receives"
    USERS ||--o{ COURSE_MESSAGES : "sends/receives"
    USERS ||--o{ FORUM_POSTS : "creates"
    USERS ||--o{ FORUM_REPLIES : "writes"
    USERS ||--o{ BOOKMARKS : "saves"
    USERS ||--o{ COLLAB_GROUPS : "creates"
    USERS ||--o{ GROUP_CHAT : "participates"
    USERS ||--o{ POSTS : "authors"

    %% Course relationships
    COURSES ||--o{ COURSE_REQUESTS : "receives requests"
    COURSES ||--o{ COURSE_MESSAGES : "facilitates communication"

    %% Job system relationships
    JOB_POSTS ||--o{ JOB_APPLICATIONS : "receives applications"
    JOB_POSTS ||--o{ MESSAGES : "enables communication"

    %% Forum relationships
    FORUM_POSTS ||--o{ FORUM_REPLIES : "receives replies"
    FORUM_POSTS ||--o{ BOOKMARKS : "can be bookmarked"

    %% Collaboration relationships
    COLLAB_GROUPS ||--o{ GROUP_CHAT : "contains messages"

    %% Additional foreign key relationships
    COURSE_REQUESTS }o--|| COURSES : "belongs to"
    JOB_APPLICATIONS }o--|| JOB_POSTS : "applies to"
    MESSAGES }o--|| JOB_POSTS : "relates to"
    COURSE_MESSAGES }o--|| COURSES : "relates to"
    FORUM_REPLIES }o--|| FORUM_POSTS : "replies to"
    BOOKMARKS }o--|| FORUM_POSTS : "bookmarks"
    GROUP_CHAT }o--|| COLLAB_GROUPS : "posted in"
```

## Key Relationships Overview

### 🔑 **Primary Entities**
- **USERS**: Central entity managing all user types (students, alumni, mentors, admins)
- **COURSES**: Academic course offerings with tutor assignments
- **JOB_POSTS**: Job opportunities posted by alumni
- **FORUM_POSTS**: Discussion forum content
- **COLLAB_GROUPS**: Study collaboration groups

### 🔗 **Relationship Types**

#### **One-to-Many Relationships**
- Users → Multiple courses (as tutors)
- Users → Multiple job posts (as posters)
- Users → Multiple applications (as applicants)
- Courses → Multiple enrollment requests
- Job Posts → Multiple applications
- Forum Posts → Multiple replies
- Collaboration Groups → Multiple chat messages

#### **Many-to-Many Relationships (via Junction Tables)**
- Users ↔ Courses (via COURSE_REQUESTS)
- Students ↔ Jobs (via JOB_APPLICATIONS)
- Users ↔ Forum Posts (via BOOKMARKS)

#### **Communication Relationships**
- **MESSAGES**: Job-related communication (Alumni ↔ Students)
- **COURSE_MESSAGES**: Course-related communication (Tutors ↔ Students)
- **GROUP_CHAT**: Group collaboration communication

### 📊 **Key Features Supported**
1. **Multi-role User System**: Students, Alumni, Mentors, Admins
2. **Academic Management**: Course creation, enrollment, tutoring
3. **Job Portal**: Job posting, applications, communication
4. **Forum System**: Discussions, replies, bookmarking
5. **Collaboration**: Study groups with messaging
6. **Content Management**: Study materials, posts with approval workflow
7. **Communication**: Multiple messaging systems for different contexts

### 🛡️ **Data Integrity**
- Foreign key constraints ensure referential integrity
- Cascade deletes maintain data consistency
- Unique constraints prevent duplicate entries
- Enum values enforce valid status states