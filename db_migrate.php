<?php
require_once __DIR__ . '/config.php';

echo "<h2>Database Migration for Voting System Must-Haves</h2>";

// 1. Create positions table
$positionsQuery = "
CREATE TABLE IF NOT EXISTS positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    max_votes INT NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE
)";
if ($mysqli->query($positionsQuery)) {
    echo "Created `positions` table successfully.<br>";
} else {
    echo "Error creating `positions` table: " . $mysqli->error . "<br>";
}

// 2. Add position_id and image_url to candidates
$addColumnQueries = [
    "ALTER TABLE candidates ADD COLUMN position_id INT DEFAULT NULL AFTER election_id",
    "ALTER TABLE candidates ADD COLUMN image_url VARCHAR(255) DEFAULT NULL AFTER manifesto",
    // Add constraints
    "ALTER TABLE candidates ADD CONSTRAINT fk_candidate_position FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE SET NULL"
];

foreach ($addColumnQueries as $q) {
    try {
        if ($mysqli->query($q)) {
            echo "Updated `candidates` table successfully.<br>";
        }
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "Skipped `candidates` update (columns/constraints already exist).<br>";
        } else {
            echo "Error updating `candidates`: " . $e->getMessage() . "<br>";
        }
    }
}

// 3. Add position_id and receipt_hash to votes
// NOTE: For 'votes', we cannot keep unique_vote constraint solely on (election_id, user_id) 
// because a user will now cast multiple votes per election (one per position).
$voteQueries = [
    "ALTER TABLE votes DROP INDEX unique_vote",
    "ALTER TABLE votes ADD COLUMN position_id INT DEFAULT NULL AFTER election_id",
    "ALTER TABLE votes ADD COLUMN receipt_hash VARCHAR(64) DEFAULT NULL AFTER user_id",
    "ALTER TABLE votes ADD CONSTRAINT fk_vote_position FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE SET NULL",
    // New uniqueness constraint: user can only vote for candidates up to position max_votes, but at database level, 
    // ensuring uniqueness on (election_id, position_id, user_id, candidate_id) prevents duplicate exact votes.
    "ALTER TABLE votes ADD UNIQUE KEY unique_vote_candidate (election_id, position_id, user_id, candidate_id)"
];

foreach ($voteQueries as $q) {
    try {
        if ($mysqli->query($q)) {
            echo "Updated `votes` table successfully.<br>";
        }
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'Can\'t DROP') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "Skipped `votes` update (constraints/columns already modified).<br>";
        } else {
            echo "Error updating `votes`: " . $e->getMessage() . "<br>";
        }
    }
}

// 4. Data Migration: Ensure every election has at least one position, and map existing candidates/votes to it.
$elections = $mysqli->query("SELECT id FROM elections")->fetch_all(MYSQLI_ASSOC);

foreach ($elections as $e) {
    $e_id = $e['id'];
    
    // Check if position exists
    $posCheck = $mysqli->query("SELECT id FROM positions WHERE election_id = $e_id LIMIT 1");
    if ($posCheck->num_rows === 0) {
        $mysqli->query("INSERT INTO positions (election_id, name, description, max_votes, sort_order) VALUES ($e_id, 'PRESIDENT', 'Head representative', 1, 1)");
        $default_pos_id = $mysqli->insert_id;
        echo "Created default PRESIDENT position for election ID: $e_id.<br>";
    } else {
        $default_pos_id = $posCheck->fetch_assoc()['id'];
    }

    // Map orphaned candidates
    $mysqli->query("UPDATE candidates SET position_id = $default_pos_id WHERE election_id = $e_id AND position_id IS NULL");
    
    // Map orphaned votes
    $mysqli->query("UPDATE votes SET position_id = $default_pos_id WHERE election_id = $e_id AND position_id IS NULL");
}

echo "<h3>Migration Finished.</h3>";
?>
