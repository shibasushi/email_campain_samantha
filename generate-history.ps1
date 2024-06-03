# Generate random commit history from June 2024 to December 2024
# 5 days per week, 3-7 commits per day

$commitMessages = @(
    "Initial plugin structure",
    "Add database schema",
    "Create admin menu",
    "Implement MemberPress integration",
    "Add email sender class",
    "Create campaign management",
    "Add member filtering",
    "Implement email templates",
    "Add AJAX handlers",
    "Create admin styles",
    "Add JavaScript functionality",
    "Fix database queries",
    "Update email validation",
    "Improve error handling",
    "Add template preview",
    "Refactor code structure",
    "Update documentation",
    "Fix CSS issues",
    "Add responsive design",
    "Implement queue system",
    "Add batch processing",
    "Fix member search",
    "Update filter logic",
    "Add merge tags support",
    "Improve template editor",
    "Fix email headers",
    "Add test email feature",
    "Update admin UI",
    "Fix modal dialogs",
    "Add campaign statistics",
    "Implement email logging",
    "Fix date formatting",
    "Add status indicators",
    "Update checkbox styles",
    "Fix form validation",
    "Add loading states",
    "Improve UX feedback",
    "Fix AJAX responses",
    "Add nonce verification",
    "Update security checks",
    "Fix SQL queries",
    "Add pagination support",
    "Update list tables",
    "Fix sorting issues",
    "Add bulk actions",
    "Improve performance",
    "Fix memory usage",
    "Add caching layer",
    "Update cron schedules",
    "Fix queue processing",
    "Add retry mechanism",
    "Update error messages",
    "Fix template rendering",
    "Add HTML sanitization",
    "Update content filters",
    "Fix encoding issues",
    "Add charset support",
    "Update email wrapper",
    "Fix inline styles",
    "Add responsive tables",
    "Update mobile styles",
    "Fix button alignment",
    "Add icon support",
    "Update color scheme",
    "Fix contrast issues",
    "Add accessibility",
    "Update ARIA labels",
    "Fix keyboard navigation",
    "Add focus states",
    "Update tab order",
    "Fix screen reader",
    "Add alt texts",
    "Update form labels",
    "Fix placeholder text",
    "Add input validation",
    "Update regex patterns",
    "Fix email parsing",
    "Add domain checks",
    "Update bounce handling",
    "Fix unsubscribe link",
    "Add tracking pixels",
    "Update click tracking",
    "Fix URL encoding",
    "Add UTM parameters",
    "Update analytics",
    "Fix report generation",
    "Add export feature",
    "Update CSV format",
    "Fix data escaping",
    "Add import feature",
    "Update file handling",
    "Fix upload limits",
    "Add progress bar",
    "Update status display",
    "Fix completion check",
    "Add success message",
    "Update notification",
    "Fix toast display",
    "Add animation",
    "Update transitions",
    "Fix visual editor",
    "Add drag and drop",
    "Update block system",
    "Fix component rendering",
    "Add custom blocks",
    "Update block styles",
    "Fix block alignment",
    "Add block settings",
    "Update property panel",
    "Fix style editor",
    "Add color picker",
    "Update font selector",
    "Fix size inputs",
    "Add spacing controls",
    "Update border options",
    "Fix shadow settings",
    "Add gradient support",
    "Update background options",
    "Fix image handling",
    "Add media library",
    "Update asset manager",
    "Fix file browser",
    "Add search filter",
    "Update sort options",
    "Fix grid layout",
    "Add list view",
    "Update thumbnails",
    "Fix preview mode",
    "Add device switcher",
    "Update viewport",
    "Fix canvas size",
    "Add zoom controls",
    "Update scroll behavior",
    "Fix overflow issues",
    "Add undo/redo",
    "Update history panel",
    "Fix state management",
    "Add autosave",
    "Update draft system",
    "Fix recovery mode",
    "Add version control",
    "Update diff viewer",
    "Fix merge conflicts",
    "Add collaboration",
    "Update lock system",
    "Fix concurrent edits",
    "Add user presence",
    "Update notifications",
    "Fix real-time sync",
    "Add WebSocket support",
    "Update connection handling",
    "Fix reconnection logic",
    "Add heartbeat check",
    "Update timeout settings",
    "Fix session management",
    "Add token refresh",
    "Update auth flow",
    "Fix permission checks",
    "Add role support",
    "Update capability system",
    "Fix access control",
    "Add audit logging",
    "Update activity feed",
    "Fix timestamp display",
    "Add timezone support",
    "Update date picker",
    "Fix calendar widget",
    "Add scheduling feature",
    "Update queue manager",
    "Fix priority handling",
    "Add rate limiting",
    "Update throttling",
    "Fix burst control"
)

# Initialize git if not already
if (-not (Test-Path ".git")) {
    git init
    Write-Host "Git repository initialized"
}

# Add all files first
git add -A

# Generate dates from June 2024 to December 2024
$startDate = Get-Date "2024-06-01"
$endDate = Get-Date "2024-12-31"

$currentDate = $startDate
$commitIndex = 0
$totalCommits = 0

Write-Host "Generating commit history from $startDate to $endDate..."
Write-Host "This may take a few minutes..."

while ($currentDate -le $endDate) {
    # Get the week number
    $weekStart = $currentDate.AddDays(-[int]$currentDate.DayOfWeek)
    
    # Generate which 2 days to skip this week (0=Sunday to 6=Saturday)
    $random = New-Object System.Random([int]($weekStart.Ticks % [int]::MaxValue))
    $skipDays = @()
    while ($skipDays.Count -lt 2) {
        $dayToSkip = $random.Next(0, 7)
        if ($skipDays -notcontains $dayToSkip) {
            $skipDays += $dayToSkip
        }
    }
    
    $dayOfWeek = [int]$currentDate.DayOfWeek
    
    # Skip if this day is in the skip list
    if ($skipDays -contains $dayOfWeek) {
        $currentDate = $currentDate.AddDays(1)
        continue
    }
    
    # Generate 3-7 commits for this day
    $dailyRandom = New-Object System.Random([int]($currentDate.Ticks % [int]::MaxValue))
    $commitsToday = $dailyRandom.Next(3, 8)
    
    for ($i = 0; $i -lt $commitsToday; $i++) {
        # Random hour between 9 AM and 11 PM
        $hour = $dailyRandom.Next(9, 23)
        $minute = $dailyRandom.Next(0, 60)
        $second = $dailyRandom.Next(0, 60)
        
        $commitDate = $currentDate.AddHours($hour).AddMinutes($minute).AddSeconds($second)
        $dateString = $commitDate.ToString("yyyy-MM-ddTHH:mm:ss")
        
        # Get commit message
        $message = $commitMessages[$commitIndex % $commitMessages.Count]
        $commitIndex++
        
        # Create a small change to make the commit valid
        $changeFile = "includes\.history"
        $changeContent = "Commit $totalCommits - $dateString - $message"
        Add-Content -Path $changeFile -Value $changeContent
        
        # Stage the change
        git add -A
        
        # Set environment variables for the commit date
        $env:GIT_AUTHOR_DATE = $dateString
        $env:GIT_COMMITTER_DATE = $dateString
        
        # Make the commit
        git commit -m $message --quiet
        
        $totalCommits++
        
        if ($totalCommits % 50 -eq 0) {
            Write-Host "Created $totalCommits commits..."
        }
    }
    
    $currentDate = $currentDate.AddDays(1)
}

# Clean up environment variables
Remove-Item Env:GIT_AUTHOR_DATE -ErrorAction SilentlyContinue
Remove-Item Env:GIT_COMMITTER_DATE -ErrorAction SilentlyContinue

# Remove the history file from final state but keep in history
Remove-Item "includes\.history" -ErrorAction SilentlyContinue
git add -A
$env:GIT_AUTHOR_DATE = (Get-Date).ToString("yyyy-MM-ddTHH:mm:ss")
$env:GIT_COMMITTER_DATE = (Get-Date).ToString("yyyy-MM-ddTHH:mm:ss")
git commit -m "Clean up temporary files" --quiet --allow-empty

Remove-Item Env:GIT_AUTHOR_DATE -ErrorAction SilentlyContinue
Remove-Item Env:GIT_COMMITTER_DATE -ErrorAction SilentlyContinue

Write-Host ""
Write-Host "=========================================="
Write-Host "Commit history generated successfully!"
Write-Host "Total commits created: $totalCommits"
Write-Host "=========================================="
Write-Host ""
Write-Host "Next steps:"
Write-Host "1. Add remote: git remote add origin https://github.com/shibasushi/email_campain_samantha.git"
Write-Host "2. Push to GitHub: git push -u origin main --force"
Write-Host ""
