# Contributing to SignNow

Thank you for considering contributing to SignNow!

## Development Setup

1. Fork and clone the repository
2. Run the setup script: `./setup.sh`
3. Create a feature branch: `git checkout -b feature/amazing-feature`
4. Make your changes
5. Run tests
6. Commit and push
7. Open a Pull Request

## Code Style

### Backend (Laravel/PHP)
- Follow PSR-12 coding standards
- Use Laravel best practices
- Write descriptive variable and method names
- Add PHPDoc comments for classes and methods
- Keep controllers thin, use services for business logic

### Frontend (Vue/JavaScript)
- Follow Vue.js style guide
- Use Composition API
- Write descriptive component and variable names
- Add JSDoc comments for complex functions
- Keep components small and focused

## Git Commit Messages

- Use present tense ("Add feature" not "Added feature")
- Use imperative mood ("Move cursor to..." not "Moves cursor to...")
- Limit first line to 72 characters
- Reference issues and pull requests

Examples:
```
Add user authentication module
Fix document upload validation
Update PDF viewer component
```

## Testing

### Backend Tests
```bash
docker-compose exec backend php artisan test
```

### Frontend Tests
```bash
docker-compose exec frontend npm run test:unit
```

## Pull Request Process

1. Update documentation for any changed functionality
2. Add tests for new features
3. Ensure all tests pass
4. Update CHANGELOG.md
5. Request review from maintainers

## Code of Conduct

- Be respectful and inclusive
- Welcome newcomers
- Accept constructive criticism
- Focus on what's best for the community

## Questions?

Feel free to open an issue or contact the maintainers.
