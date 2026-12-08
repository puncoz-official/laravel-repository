# Contributing

Contributions are **welcome** and will be fully **credited**.

Please read and understand the contribution guide before creating an issue or pull request.

## Etiquette

This project is open source, and as such, the maintainers give their free time to build and maintain the source code
held within. They make the code freely available in the hope that it will be of use to other developers. It would be
extremely unfair for them to suffer abuse or anger for their hard work.

Please be considerate towards maintainers when raising issues or presenting pull requests. Let's show the
world that developers are civilized and selfless people.

It's the duty of the maintainer to ensure that all submissions to the project are of sufficient
quality to benefit the project. Many developers have different skillsets, strengths, and weaknesses. Respect the maintainer's decision, and do not be upset or abusive if your submission is not used.

## Viability

When requesting or submitting new features, first consider whether it might be useful to others. Open
source projects are used by many developers, who may have entirely different needs to your own. Think about
whether or not your feature is likely to be used by other users of the project.

## Procedure

Before filing an issue:

- Attempt to replicate the problem, to ensure that it wasn't a coincidental incident.
- Check to make sure your feature suggestion isn't already present within the project.
- Check the pull requests tab to ensure that the bug doesn't have a fix in progress.
- Check the pull requests tab to ensure that the feature isn't already in progress.

Before submitting a pull request:

- Check the codebase to ensure that your feature doesn't already exist.
- Check the pull requests to ensure that another person hasn't already submitted the feature or fix.

## How work is done here

The working agreement for this repository — for people and AI agents alike — is
[`AGENTS.md`](../AGENTS.md). The parts a contributor meets first:

- **A feature or a change in behaviour starts with a decision record.** Open a discussion or a
  draft pull request with an ADR written from [`docs/_templates/adr.md`](../docs/_templates/adr.md),
  and wait for the maintainer's approval before building it
  ([how](../docs/maintainer-guide/adr/index.md)). A bug fix that restores documented behaviour,
  a test, or a documentation fix needs none.
- **Tests and documentation ship with the change.** The pages to update are listed in
  [`AGENTS.md` §8](../AGENTS.md#8-documentation-duties).
- **Set up and run the checks** as [Development](../docs/maintainer-guide/development.md)
  describes: `composer install`, `composer test`, `composer analyse`.
- **What counts as a breaking change** is in [Release](../docs/maintainer-guide/release.md).

## Requirements

If the project maintainer has any additional requirements, you will find them listed here.

- **[PSR-12 Coding Standard](https://www.php-fig.org/psr/psr-12/)** - CI runs PHP CS Fixer with `.php_cs.dist.php` on every push and commits the fixes, so you do not have to.

- **Add tests!** - Your patch won't be accepted if it doesn't have tests.

- **Document any change in behaviour** - Make sure the `README.md` and any other relevant documentation are kept up-to-date.

- **Consider our release cycle** - We try to follow [SemVer v2.0.0](https://semver.org/). Randomly breaking public APIs is not an option.

- **One pull request per feature** - If you want to do more than one thing, send multiple pull requests.

- **Send coherent history** - Make sure each individual commit in your pull request is meaningful. If you had to make multiple intermediate commits while developing, please [squash them](https://www.git-scm.com/book/en/v2/Git-Tools-Rewriting-History#Changing-Multiple-Commit-Messages) before submitting.

**Happy coding**!
